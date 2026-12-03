<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        return SongResource::collection(
            $request->user()->favorites()->published()->with(['category', 'lyricCues'])->orderBy('title')->paginate(50)
        );
    }

    public function store(Request $request, Song $song): JsonResponse
    {
        abort_unless($song->is_published && $song->rights_verified_at, 404);
        $request->user()->favorites()->syncWithoutDetaching([$song->id]);

        return response()->json(['message' => 'Song added to favorites.'], 201);
    }

    public function destroy(Request $request, Song $song): JsonResponse
    {
        $request->user()->favorites()->detach($song->id);

        return response()->json(['message' => 'Song removed from favorites.']);
    }
}
