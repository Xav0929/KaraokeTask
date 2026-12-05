<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\QueueItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueAdvanceController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['song_id' => ['required', 'integer']]);
        $userId = $request->user()->id;

        $nextSongId = DB::transaction(function () use ($userId, $data) {
            $items = QueueItem::where('user_id', $userId)->orderBy('position')->lockForUpdate()->get();

            // Remove the finished song only if it is at the top of the queue.
            if ($items->isNotEmpty() && (int) $items->first()->song_id === (int) $data['song_id']) {
                $items->first()->delete();
                $items = $items->slice(1)->values();

                foreach ($items as $i => $item) {
                    if ((int) $item->position !== $i + 1) {
                        QueueItem::whereKey($item->id)->update(['position' => $i + 1]);
                    }
                }
            }

            return $items->first()?->song_id;
        });

        return response()->json([
            'next_id' => $nextSongId ? (int) $nextSongId : null,
        ]);
    }
}