<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\ListeningActivity;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $songs = $request->user()->listeningActivities()
            ->with(['song.category', 'song.lyricCues'])
            ->latest('played_at')
            ->get()
            ->unique('song_id')
            ->take(20)
            ->values();

        return response()->json([
            'data' => $songs->map(fn (ListeningActivity $activity) => [
                'played_at' => $activity->played_at,
                'song' => (new SongResource($activity->song))->resolve(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['song_id' => ['required', 'integer', 'exists:songs,id']]);
        $song = Song::published()->findOrFail($data['song_id']);
        $activity = $request->user()->listeningActivities()->create([
            'song_id' => $song->id,
            'played_at' => now(),
        ]);

        return response()->json(['played_at' => $activity->played_at], 201);
    }

    public function recommendations(Request $request): JsonResponse
    {
        $recentIds = $request->user()->listeningActivities()->latest('played_at')->limit(30)->pluck('song_id');
        $recommendations = Song::published()
            ->with(['category', 'lyricCues'])
            ->withCount('listeningActivities')
            ->whereNotIn('id', $recentIds)
            ->orderByDesc('listening_activities_count')
            ->orderBy('title')
            ->limit(20)
            ->get();

        return response()->json(['data' => SongResource::collection($recommendations)->resolve()]);
    }
}
