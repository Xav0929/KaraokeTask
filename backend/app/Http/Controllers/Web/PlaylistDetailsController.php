<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PlaylistDetailsController extends Controller
{
    public function __invoke(Request $request, Playlist $playlist): RedirectResponse
    {
        abort_unless($playlist->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80', Rule::unique('playlists')->where('user_id', $request->user()->id)->ignore($playlist->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_cover' => ['nullable', 'boolean'],
        ]);

        $playlist->name = trim($data['name']);
        $playlist->description = isset($data['description']) ? trim($data['description']) : null;

        if ($request->boolean('remove_cover') && $playlist->cover_path) {
            Storage::disk('public')->delete($playlist->cover_path);
            $playlist->cover_path = null;
        }

        if ($request->hasFile('cover')) {
            if ($playlist->cover_path) {
                Storage::disk('public')->delete($playlist->cover_path);
            }
            $playlist->cover_path = $request->file('cover')->store('playlist-covers', 'public');
        }

        $playlist->save();

        return redirect()
            ->route('home', ['view' => 'playlist', 'playlist' => $playlist->id])
            ->with('status', 'Playlist updated.');
    }
}