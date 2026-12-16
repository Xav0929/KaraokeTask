<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Song;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AlbumController extends Controller
{
    public function index()
    {
        return view('admin.albums.index', [
            'albums' => Album::withCount('songs')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.albums.form', [
            'album' => null,
            'songs' => Song::orderBy('title')->get(['id', 'title', 'artist']),
            'selected' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $album = DB::transaction(function () use ($data) {
            $album = Album::create(Arr::except($data, 'song_ids'));
            $this->syncSongs($album, $data['song_ids'] ?? []);

            return $album;
        });

        return redirect()->route('admin.albums.index')->with('status', "Album \"{$album->name}\" created.");
    }

    public function edit(Album $album)
    {
        return view('admin.albums.form', [
            'album' => $album,
            'songs' => Song::orderBy('title')->get(['id', 'title', 'artist']),
            'selected' => $album->songs()->pluck('songs.id')->all(),
        ]);
    }

    public function update(Request $request, Album $album): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($album, $data) {
            $album->update(Arr::except($data, 'song_ids'));
            $this->syncSongs($album, $data['song_ids'] ?? []);
        });

        return redirect()->route('admin.albums.index')->with('status', "Album \"{$album->name}\" updated.");
    }

    public function destroy(Album $album): RedirectResponse
    {
        $album->delete();

        return redirect()->route('admin.albums.index')->with('status', 'Album deleted. Its songs stay in the library.');
    }

    private function validated(Request $request): array
    {
        $request->merge(['is_published' => $request->boolean('is_published')]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'cover_url' => ['nullable', 'url:https', 'max:2048'],
            'is_published' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'song_ids' => ['nullable', 'array', 'max:500'],
            'song_ids.*' => ['integer', 'distinct', 'exists:songs,id'],
        ]);

        $data['name'] = trim($data['name']);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    private function syncSongs(Album $album, array $ids): void
    {
        $album->songs()->sync(
            collect($ids)->values()->mapWithKeys(fn ($id, $i) => [(int) $id => ['position' => $i + 1]])->all()
        );
    }
}