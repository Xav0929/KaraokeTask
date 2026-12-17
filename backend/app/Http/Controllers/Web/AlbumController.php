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

        return redirect()->route('home', ['view' => 'discover'])->with('status', "Album \"{$album->name}\" created.");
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

        return redirect()->route('home', ['view' => 'discover'])->with('status', "Album \"{$album->name}\" updated.");
    }

    public function destroy(Album $album): RedirectResponse
    {
        $album->delete();

        return redirect()->route('home', ['view' => 'discover'])->with('status', 'Album deleted. Its songs stay in the library.');
    }

    private function validated(Request $request): array
    {
        $request->merge(['is_published' => $request->boolean('is_published')]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'cover_url' => ['nullable', 'string', 'max:400000', function ($attribute, $value, $fail) {
                $isLink = preg_match('#^https://\S+$#', $value) === 1;
                $comma = strpos($value, ',');
                $isImage = preg_match('#^data:image/(jpeg|png|webp);base64,#', $value) === 1
                    && $comma !== false
                    && strspn(substr($value, $comma + 1), 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=') === strlen($value) - $comma - 1;
                if (! $isLink && ! $isImage) {
                    $fail('The cover must be an image (JPG, PNG or WEBP).');
                }
            }],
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