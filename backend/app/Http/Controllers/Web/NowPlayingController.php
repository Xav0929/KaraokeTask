<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NowPlayingController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'playing' => ['required', 'boolean'],
            'song_id' => ['nullable', 'integer', 'exists:songs,id'],
        ]);

        $key = 'now_playing.'.$request->user()->id;

        if ($request->boolean('playing') && ! empty($data['song_id'])) {
            Cache::put($key, ['song_id' => (int) $data['song_id']], now()->addSeconds(25));
        } else {
            Cache::forget($key);
        }

        return response()->json(['ok' => true]);
    }
}