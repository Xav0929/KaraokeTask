<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Song;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'view' => ['nullable', 'string', 'max:30'],
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:70'],
            'playlist' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $view = $request->query('view', 'discover');
        $playlist = $user?->playlists()->with('songs')->find($request->query('playlist'));
        $query = trim((string) $request->query('q', ''));
        $category = $request->query('category');

        $songs = Song::published()
            ->with(['category', 'lyricCues'])
            ->when($query !== '', function ($builder) use ($query) {
                $term = '%'.addcslashes(mb_strtolower($query), '%_\\').'%';
                $builder->where(function ($builder) use ($term) {
                    $builder->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(artist) LIKE ?', [$term]);
                });
            })
            ->when($category, fn ($builder) => $builder->whereHas('category', fn ($categories) => $categories->where('slug', $category)));

        if ($user && $view === 'favorites') {
            $songs->whereHas('favoritedBy', fn ($query) => $query->where('users.id', $user->id));
        } elseif ($user && $view === 'recent') {
            $recentIds = $user->listeningActivities()->latest('played_at')->limit(30)->pluck('song_id');
            $orderedIds = $recentIds->unique()->values();
            $songs->whereIn('id', $orderedIds);
            if ($orderedIds->isNotEmpty()) {
                $case = $orderedIds->map(fn ($id) => 'WHEN ? THEN ?')->implode(' ');
                $bindings = $orderedIds->flatMap(fn ($id, $index) => [$id, $index])->all();
                $songs->orderByRaw("CASE songs.id {$case} ELSE 999 END", $bindings);
            }
        } elseif ($user && $view === 'playlist') {
            if ($playlist) {
                $songs->whereHas('playlists', fn ($query) => $query->where('playlists.id', $playlist->id))
                    ->join('playlist_song', 'songs.id', '=', 'playlist_song.song_id')
                    ->where('playlist_song.playlist_id', $playlist->id)
                    ->orderBy('playlist_song.position')
                    ->select('songs.*');
            } else {
                $songs->whereRaw('1 = 0');
            }
        } elseif ($view === 'popular') {
            $songs->withCount('listeningActivities')
                ->orderByDesc('listening_activities_count')
                ->orderBy('title');
        } elseif ($view === 'recently-added') {
            $songs->orderByDesc('created_at');
        } else {
            $songs->orderBy('title');
        }

        return view('dashboard', [
            'songs' => $songs->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'playlists' => $user?->playlists()->withCount('songs')->orderBy('name')->get() ?? collect(),
            'playlist' => $playlist,
            'view' => $view,
            'search' => $query,
            'selectedCategory' => $category,
            'favoriteIds' => $user?->favorites()->pluck('songs.id')->all() ?? [],
            'queue' => $user?->queueItems()->with('song')->get() ?? collect(),
        ]);
    }

    public function queue(Request $request)
    {
        return view('queue', [
            'items' => $request->user()->queueItems()->with('song')->get(),
        ]);
    }
}
