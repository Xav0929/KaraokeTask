<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\Category;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SongController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:120'],
            'category' => ['sometimes', 'string', 'max:70'],
            'language' => ['sometimes', 'string', 'max:40'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $songs = Song::published()
            ->with(['category', 'lyricCues'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $term = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
                    $query->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(artist) LIKE ?', [$term]);
                });
            })
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('category', fn ($category) => $category->where('slug', $slug)))
            ->when($filters['language'] ?? null, fn ($query, $language) => $query->where('language', $language))
            ->orderBy('title')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return SongResource::collection($songs);
    }

    public function categories(): JsonResponse
    {
        return response()->json(['data' => Category::query()->orderBy('name')->get(['id', 'name', 'slug'])]);
    }

    public function show(Song $song): SongResource
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);

        return new SongResource($song->load(['category', 'lyricCues']));
    }

    public function playback(Song $song): JsonResponse
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);

        return response()->json((new SongResource($song))->resolve()['playback']);
    }

    public function lyrics(Song $song): JsonResponse
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);
        $cues = $song->lyricCues()->get(['time_ms', 'text']);

        return response()->json(['data' => $cues]);
    }
}
