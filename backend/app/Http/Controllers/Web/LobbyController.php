<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Lobby;
use App\Models\LobbyQueueItem;
use App\Models\Song;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LobbyController extends Controller
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user) {
            Lobby::where('host_id', $user->id)->delete();
            DB::table('lobby_members')->where('user_id', $user->id)->delete();

            $first = explode(' ', trim($user->name))[0];
            $lobby = Lobby::create([
                'host_id' => $user->id,
                'name' => $first."'s room",
                'code' => $this->newCode(),
            ]);
            $lobby->members()->attach($user->id);
        });

        return back()->with('status', 'Room created. Share the code with your friends.');
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'size:6']]);
        $user = $request->user();
        $lobby = Lobby::where('code', strtoupper(trim($data['code'])))->first();

        if (! $lobby) {
            return back()->withErrors(['code' => 'No room found with that code.']);
        }

        if (Lobby::where('host_id', $user->id)->where('id', '!=', $lobby->id)->exists()) {
            return back()->withErrors(['code' => 'Close your own room before joining another.']);
        }

        DB::table('lobby_members')->where('user_id', $user->id)->where('lobby_id', '!=', $lobby->id)->delete();
        $lobby->members()->syncWithoutDetaching([$user->id]);

        return back()->with('status', 'Joined '.$lobby->name.'.');
    }

    public function leave(Request $request, Lobby $lobby): RedirectResponse
    {
        abort_if($lobby->host_id === $request->user()->id, 403);
        $lobby->members()->detach($request->user()->id);

        return back()->with('status', 'You left the room.');
    }

    public function destroy(Request $request, Lobby $lobby): RedirectResponse
    {
        abort_unless($lobby->host_id === $request->user()->id, 403);
        $lobby->delete();

        return back()->with('status', 'Room closed.');
    }

    public function addSong(Request $request, Lobby $lobby, Song $song): RedirectResponse
    {
        abort_unless($lobby->hasMember($request->user()), 403);
        abort_unless($song->is_published, 404);

        $message = DB::transaction(function () use ($lobby, $song, $request) {
            if ($lobby->queueItems()->where('song_id', $song->id)->exists()) {
                return 'That song is already in the lobby queue.';
            }

            LobbyQueueItem::create([
                'lobby_id' => $lobby->id,
                'song_id' => $song->id,
                'added_by' => $request->user()->id,
                'position' => (int) $lobby->queueItems()->max('position') + 1,
            ]);

            return 'Song added to the lobby queue.';
        });

        return back()->with('status', $message);
    }

    public function removeItem(Request $request, Lobby $lobby, LobbyQueueItem $item): RedirectResponse
    {
        abort_unless($item->lobby_id === $lobby->id, 404);

        abort_unless($lobby->host_id === $request->user()->id, 403);

        DB::transaction(function () use ($lobby, $item) {
            $item->delete();
            $lobby->queueItems()->get()->each(function ($row, $i) {
                if ((int) $row->position !== $i + 1) {
                    $row->update(['position' => $i + 1]);
                }
            });
        });

        return back()->with('status', 'Song removed.');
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