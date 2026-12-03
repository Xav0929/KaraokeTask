<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\QueueItem;
use App\Models\Song;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()->queueItems()->with(['song.category', 'song.lyricCues'])->get();

        return response()->json(['data' => $items->map(fn (QueueItem $item) => [
            'id' => $item->id,
            'position' => $item->position,
            'song' => (new SongResource($item->song))->resolve(),
        ])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['song_id' => ['required', 'integer', 'exists:songs,id']]);
        $song = Song::published()->findOrFail($data['song_id']);
        $user = $request->user();

        $item = DB::transaction(function () use ($user, $song) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->queueItems()->count() >= 100) {
                abort(422, 'The queue is limited to 100 songs.');
            }

            return $user->queueItems()->create([
                'song_id' => $song->id,
                'position' => ((int) $user->queueItems()->max('position')) + 1,
            ]);
        });

        return response()->json(['id' => $item->id, 'position' => $item->position], 201);
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'item_ids' => ['required', 'array', 'max:100'],
            'item_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($data, $user) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $current = $user->queueItems()->lockForUpdate()->get();
            $currentItemIds = $current->pluck('id')->sort()->values()->all();
            $requestedItemIds = collect($data['item_ids'])->sort()->values()->all();

            if ($currentItemIds !== $requestedItemIds) {
                throw ValidationException::withMessages([
                    'item_ids' => 'Reorder must include every queue item exactly once.',
                ]);
            }

            $current->each->delete();
            foreach ($data['item_ids'] as $position => $itemId) {
                $songId = $current->firstWhere('id', $itemId)->song_id;
                $user->queueItems()->create(['song_id' => $songId, 'position' => $position + 1]);
            }
        });

        return $this->index($request);
    }

    public function destroy(Request $request, QueueItem $item): JsonResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $user = $request->user();

        DB::transaction(function () use ($item, $user) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $songIds = $user->queueItems()
                ->whereKeyNot($item->id)
                ->orderBy('position')
                ->pluck('song_id');
            $user->queueItems()->delete();

            foreach ($songIds as $position => $songId) {
                $user->queueItems()->create(['song_id' => $songId, 'position' => $position + 1]);
            }
        });

        return response()->json(['message' => 'Queue item removed.']);
    }

    public function clear(Request $request): JsonResponse
    {
        $request->user()->queueItems()->delete();

        return response()->json(['message' => 'Queue cleared.']);
    }
}
