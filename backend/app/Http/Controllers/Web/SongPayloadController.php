<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SongPayloadController extends Controller
{
    public function __invoke(Request $request, Song $song): JsonResponse
    {
        abort_unless(($song->is_published && $song->rights_verified_at) || $request->user()?->role === 'admin', 404);

        $song->load('lyricCues');

        return response()->json([
            'id' => $song->id,
            'title' => $song->title,
            'artist' => $song->artist,
            'duration' => $song->duration_seconds,
            'provider' => $song->media_provider,
            'reference' => $song->media_reference,
            'credit' => $song->license_name,
            'credit_url' => $song->license_url,
            'cues' => $song->lyricCues->sortBy('position')
                ->map(fn ($cue) => ['t' => $cue->time_ms, 'text' => $cue->text])
                ->values(),
        ]);
    }
}