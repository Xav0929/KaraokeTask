<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\QueueItem;
use App\Models\Song;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    public function show(Song $song)
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);

        return view('player', ['song' => $song->load(['category', 'lyricCues'])]);
    }

    public function play(Request $request, Song $song): RedirectResponse|JsonResponse
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);
        $request->user()->listeningActivities()->create([
            'song_id' => $song->id,
            'played_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Playback recorded.'], 201);
        }

        return redirect()->route('songs.show', $song);
    }

    public function favorite(Request $request, Song $song): RedirectResponse
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);
        $request->user()->favorites()->syncWithoutDetaching([$song->id]);

        return back()->with('status', 'Added to favorites.');
    }

    public function unfavorite(Request $request, Song $song): RedirectResponse
    {
        $request->user()->favorites()->detach($song->id);

        return back()->with('status', 'Removed from favorites.');
    }

    public function addToQueue(Request $request, Song $song): RedirectResponse
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);
        $user = $request->user();

        DB::transaction(function () use ($user, $song) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $position = $user->queueItems()->max('position');
            if ($user->queueItems()->count() >= 100) {
                abort(422, 'The queue is limited to 100 songs.');
            }

            $user->queueItems()->create([
                'song_id' => $song->id,
                'position' => ((int) $position) + 1,
            ]);
        });

        return back()->with('status', 'Added to your queue.');
    }

    public function removeFromQueue(Request $request, QueueItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $user = $request->user();

        DB::transaction(function () use ($item, $user) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $songIds = $user->queueItems()->whereKeyNot($item->id)->orderBy('position')->pluck('song_id');
            $user->queueItems()->delete();
            foreach ($songIds as $position => $songId) {
                $user->queueItems()->create(['song_id' => $songId, 'position' => $position + 1]);
            }
        });

        return back()->with('status', 'Removed from queue.');
    }
}
