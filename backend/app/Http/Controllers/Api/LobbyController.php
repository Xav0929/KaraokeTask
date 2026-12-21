<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lobby;
use App\Models\LobbyQueueItem;
use App\Models\Song;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LobbyController extends Controller
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** The room the signed-in user is in (or null), plus a one-time "you were removed" note. */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $lobby = $this->currentLobby($user);

        if (! $lobby) {
            return response()->json(['lobby' => null, 'kicked' => Cache::pull('lobby_kicked.'.$user->id)]);
        }

        return response()->json(['lobby' => $this->payload($lobby, $user), 'kicked' => null]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $lobby = DB::transaction(function () use ($user) {
            Lobby::where('host_id', $user->id)->delete();
            DB::table('lobby_members')->where('user_id', $user->id)->delete();

            $first = explode(' ', trim($user->name))[0];
            $lobby = Lobby::create([
                'host_id' => $user->id,
                'name' => $first."'s room",
                'code' => $this->newCode(),
            ]);
            $lobby->members()->attach($user->id);

            return $lobby;
        });

        return response()->json(['lobby' => $this->payload($lobby, $user)], 201);
    }

    public function join(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'size:6']]);
        $user = $request->user();
        $lobby = Lobby::where('code', strtoupper(trim($data['code'])))->first();

        if (! $lobby) {
            throw ValidationException::withMessages(['code' => ['No room found with that code.']]);
        }

        if (Lobby::where('host_id', $user->id)->where('id', '!=', $lobby->id)->exists()) {
            throw ValidationException::withMessages(['code' => ['Close your own room before joining another.']]);
        }

        DB::table('lobby_members')->where('user_id', $user->id)->where('lobby_id', '!=', $lobby->id)->delete();
        $lobby->members()->syncWithoutDetaching([$user->id]);
        Cache::forget('lobby_kicked.'.$user->id);

        return response()->json(['lobby' => $this->payload($lobby, $user)]);
    }

    public function leave(Request $request): JsonResponse
    {
        $user = $request->user();
        $lobby = $this->currentLobby($user);
        abort_unless($lobby, 404, 'You are not in a room.');
        abort_if($lobby->host_id === $user->id, 403, 'You are the host. Close the room instead.');

        $lobby->members()->detach($user->id);

        return response()->json(['lobby' => null]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $lobby = $this->currentLobby($user);
        abort_unless($lobby && $lobby->host_id === $user->id, 403, 'Only the host can close the room.');

        $lobby->delete();

        return response()->json(['lobby' => null]);
    }

    public function addSong(Request $request): JsonResponse
    {
        $user = $request->user();
        $lobby = $this->currentLobby($user);
        abort_unless($lobby, 404, 'You are not in a room.');

        $data = $request->validate(['song_id' => ['required', 'integer']]);
        $song = Song::published()->find($data['song_id']);
        if (! $song) {
            throw ValidationException::withMessages(['song_id' => ['That song is not available.']]);
        }

        DB::transaction(function () use ($lobby, $song, $user) {
            if ($lobby->queueItems()->where('song_id', $song->id)->exists()) {
                throw ValidationException::withMessages(['song_id' => ['That song is already in the room queue.']]);
            }

            LobbyQueueItem::create([
                'lobby_id' => $lobby->id,
                'song_id' => $song->id,
                'added_by' => $user->id,
                'position' => (int) $lobby->queueItems()->max('position') + 1,
            ]);
        });

        return response()->json(['lobby' => $this->payload($lobby->fresh(), $user)]);
    }

    public function removeItem(Request $request, LobbyQueueItem $item): JsonResponse
    {
        $user = $request->user();
        $lobby = $this->currentLobby($user);
        abort_unless($lobby && $lobby->host_id === $user->id, 403, 'Only the host can remove songs.');
        abort_unless($item->lobby_id === $lobby->id, 404);

        DB::transaction(function () use ($lobby, $item) {
            $item->delete();
            $lobby->queueItems()->get()->each(function ($row, $i) {
                if ((int) $row->position !== $i + 1) {
                    $row->update(['position' => $i + 1]);
                }
            });
        });

        return response()->json(['lobby' => $this->payload($lobby->fresh(), $user)]);
    }

    public function kick(Request $request, User $member): JsonResponse
    {
        $user = $request->user();
        $lobby = $this->currentLobby($user);
        abort_unless($lobby && $lobby->host_id === $user->id, 403, 'Only the host can remove people.');
        abort_if($member->id === $lobby->host_id, 422, 'The host cannot be removed.');

        $lobby->members()->detach($member->id);
        Cache::put('lobby_kicked.'.$member->id, $lobby->name, now()->addMinutes(10));

        return response()->json(['lobby' => $this->payload($lobby->fresh(), $user)]);
    }

    private function currentLobby(User $user): ?Lobby
    {
        return Lobby::whereHas('members', fn ($q) => $q->where('users.id', $user->id))->first();
    }

    private function payload(Lobby $lobby, User $viewer): array
    {
        $lobby->load(['members', 'queueItems.song', 'queueItems.addedBy']);

        return [
            'id' => $lobby->id,
            'name' => $lobby->name,
            'code' => $lobby->code,
            'is_host' => $lobby->host_id === $viewer->id,
            'members' => $lobby->members->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'is_host' => $m->id === $lobby->host_id,
            ])->values()->all(),
            'queue' => $lobby->queueItems->filter(fn ($i) => $i->song)->map(fn ($i) => [
                'id' => $i->id,
                'position' => (int) $i->position,
                'song' => ['id' => $i->song->id, 'title' => $i->song->title, 'artist' => $i->song->artist],
                'added_by' => $i->addedBy?->name,
            ])->values()->all(),
            'now_playing' => $lobby->now_playing_song_id
                ? ['song_id' => (int) $lobby->now_playing_song_id, 'paused' => (bool) $lobby->now_playing_paused]
                : null,
        ];
    }

    private function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Lobby::where('code', $code)->exists());

        return $code;
    }
}