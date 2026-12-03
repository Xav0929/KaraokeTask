<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlaylistController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80', Rule::unique('playlists')->where('user_id', $request->user()->id)],
        ]);
        $playlist = $request->user()->playlists()->create(['name' => trim($data['name'])]);

        return redirect()->route('home', ['view' => 'playlist', 'playlist' => $playlist->id]);
    }

    public function update(Request $request, Playlist $playlist): RedirectResponse
    {
        $this->authorizePlaylist($request, $playlist);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80', Rule::unique('playlists')->where('user_id', $request->user()->id)->ignore($playlist->id)],
        ]);
        $playlist->update(['name' => trim($data['name'])]);

        return back()->with('status', 'Playlist renamed.');
    }

    public function destroy(Request $request, Playlist $playlist): RedirectResponse
    {
        $this->authorizePlaylist($request, $playlist);
        $playlist->delete();

        return redirect()->route('home', ['view' => 'discover']);
    }

    public function addSong(Request $request, Playlist $playlist, Song $song): RedirectResponse
    {
        $this->authorizePlaylist($request, $playlist);
        abort_unless($song->is_published && $song->rights_verified_at, 404);
        $playlist->songs()->syncWithoutDetaching([
            $song->id => ['position' => ((int) $playlist->songs()->max('position')) + 1],
        ]);

        return back()->with('status', 'Added to playlist.');
    }

    public function removeSong(Request $request, Playlist $playlist, Song $song): RedirectResponse
    {
        $this->authorizePlaylist($request, $playlist);
        $playlist->songs()->detach($song->id);

        return back()->with('status', 'Removed from playlist.');
    }

    private function authorizePlaylist(Request $request, Playlist $playlist): void
    {
        abort_unless($playlist->user_id === $request->user()->id, 404);
    }
}
