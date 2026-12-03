<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlaylistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->playlists()->withCount('songs')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80', Rule::unique('playlists')->where('user_id', $request->user()->id)],
        ]);

        return response()->json(['data' => $request->user()->playlists()->create(['name' => trim($data['name'])])], 201);
    }

    public function show(Request $request, Playlist $playlist)
    {
        $this->authorizePlaylist($request, $playlist);

        return SongResource::collection($playlist->songs()->published()->with(['category', 'lyricCues'])->paginate(50));
    }

    public function update(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylist($request, $playlist);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80', Rule::unique('playlists')->where('user_id', $request->user()->id)->ignore($playlist->id)],
        ]);
        $playlist->update(['name' => trim($data['name'])]);

        return response()->json(['data' => $playlist->fresh()]);
    }

    public function destroy(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylist($request, $playlist);
        $playlist->delete();

        return response()->json(['message' => 'Playlist deleted.']);
    }

    public function addSong(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylist($request, $playlist);
        $data = $request->validate(['song_id' => ['required', 'integer', 'exists:songs,id']]);
        $song = Song::published()->findOrFail($data['song_id']);
        $position = (int) $playlist->songs()->max('position') + 1;
        $playlist->songs()->syncWithoutDetaching([$song->id => ['position' => $position]]);

        return response()->json(['message' => 'Song added to playlist.'], 201);
    }

    public function removeSong(Request $request, Playlist $playlist, Song $song): JsonResponse
    {
        $this->authorizePlaylist($request, $playlist);
        $playlist->songs()->detach($song->id);

        return response()->json(['message' => 'Song removed from playlist.']);
    }

    private function authorizePlaylist(Request $request, Playlist $playlist): void
    {
        abort_unless($playlist->user_id === $request->user()->id, 404);
    }
}
