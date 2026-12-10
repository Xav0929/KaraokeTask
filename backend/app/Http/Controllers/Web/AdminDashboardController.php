<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Song;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'songs' => Song::count(),
            'published' => Song::where('is_published', true)->count(),
            'users' => User::count(),
            'plays' => DB::table('listening_activities')->count(),
            'today' => DB::table('listening_activities')->where('played_at', '>=', now()->startOfDay())->count(),
        ];

        $topSongs = DB::table('listening_activities as a')
            ->join('songs as s', 's.id', '=', 'a.song_id')
            ->select('s.id', 's.title', 's.artist', DB::raw('COUNT(*) as plays'))
            ->groupBy('s.id', 's.title', 's.artist')
            ->orderByDesc('plays')
            ->limit(8)
            ->get();

        $recent = DB::table('listening_activities as a')
            ->join('songs as s', 's.id', '=', 'a.song_id')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->select('s.title', 's.artist', 'u.name as user', 'a.played_at')
            ->orderByDesc('a.played_at')
            ->limit(10)
            ->get();

        // Who is playing right now (each player reports every ~10 seconds).
        $live = [];
        $songs = Song::pluck('title', 'id');
        $artists = Song::pluck('artist', 'id');
        foreach (User::pluck('name', 'id') as $id => $name) {
            $np = Cache::get('now_playing.'.$id);
            if ($np && isset($songs[$np['song_id']])) {
                $live[] = ['user' => $name, 'title' => $songs[$np['song_id']], 'artist' => $artists[$np['song_id']]];
            }
        }

        return view('admin-dashboard', compact('stats', 'topSongs', 'recent', 'live'));
    }
}