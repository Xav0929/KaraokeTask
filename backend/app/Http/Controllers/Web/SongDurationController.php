<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SongDurationController extends Controller
{
    public function __invoke(Request $request, Song $song): JsonResponse
    {
        abort_unless($song->is_published, 404);

        $data = $request->validate(['seconds' => ['required', 'integer', 'min:5', 'max:10800']]);

        // Only fills an empty length, so it can't be overwritten later.
        if (! $song->duration_seconds) {
            $song->forceFill(['duration_seconds' => $data['seconds']])->save();
        }

        return response()->json(['seconds' => $song->duration_seconds]);
    }
}