<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Album;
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
            'album' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $isAdmin = $user?->role === 'admin';
        $view = $request->query('view', 'discover');
        $playlist = $user?->playlists()->with('songs')->find($request->query('playlist'));
        $query = trim((string) $request->query('q', ''));
        $category = $request->query('category');
        $album = $view === 'album' ? Album::when(! $isAdmin, fn ($q) => $q->where('is_published', true))->find($request->query('album')) : null;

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
        } elseif ($view === 'album') {
            if ($album) {
                $songs->join('album_song', 'songs.id', '=', 'album_song.song_id')
                    ->where('album_song.album_id', $album->id)
                    ->orderBy('album_song.position')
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

        $shelves = [];
        if ($view === 'discover' && $query === '' && ! $category) {
            $byIds = fn (array $ids) => Song::published()->with('category')->whereIn('id', $ids)->get()
                ->sortBy(fn ($s) => array_search($s->id, $ids))->values();

            $shelves[] = ['title' => 'Popular', 'songs' => Song::published()->with('category')
                ->whereHas('listeningActivities')->withCount('listeningActivities')
                ->orderByDesc('listening_activities_count')->limit(12)->get()];

            if ($user) {
                $topIds = $user->listeningActivities()->selectRaw('song_id, COUNT(*) as plays')
                    ->groupBy('song_id')->orderByDesc('plays')->limit(12)->pluck('song_id')->all();
                $shelves[] = ['title' => 'Your most played', 'songs' => $byIds($topIds)];

                $recentIds = $user->listeningActivities()->latest('played_at')->limit(40)->pluck('song_id')
                    ->unique()->take(12)->values()->all();
                $shelves[] = ['title' => 'Recently played', 'songs' => $byIds($recentIds)];
            }

            $shelves[] = ['title' => 'Recently added', 'songs' => Song::published()->with('category')
                ->orderByDesc('created_at')->limit(12)->get()];

            $order = ['Recently played', 'Your most played', 'Popular', 'Recently added'];
            $merged = collect($shelves)
                ->sortBy(fn ($s) => array_search($s['title'], $order))
                ->flatMap(fn ($s) => $s['songs'])
                ->unique('id')
                ->take(16)
                ->values();
            $label = fn (int $n) => $n.' '.($n === 1 ? 'song' : 'songs');
            $total = Song::published()->count();
            $cards = [];

            $albumTones = ['album-crimson', 'album-amber', 'album-blue', 'album-rose', 'album-green', 'album-coral'];
            $albumRows = Album::query()->when(! $isAdmin, fn ($q) => $q->where('is_published', true))
                ->withCount(['songs' => fn ($q) => $q->published()])
                ->orderBy('sort_order')->orderBy('name')->get()
                ->filter(fn ($a) => $isAdmin || $a->songs_count > 0)->values();
            $albumSongIds = $isAdmin
                ? \Illuminate\Support\Facades\DB::table('album_song')->orderBy('position')->get()->groupBy('album_id')->map(fn ($rows) => $rows->pluck('song_id')->all())
                : collect();
            foreach ($albumRows as $i => $alb) {
                $cards[] = ['title' => $alb->name, 'sub' => 'Album · '.$label($alb->songs_count), 'url' => route('home', ['view' => 'album', 'album' => $alb->id]), 'icon' => '♫', 'tone' => $albumTones[$i % count($albumTones)], 'cover' => $alb->cover_url, 'draft' => ! $alb->is_published, 'album' => $isAdmin ? ['id' => $alb->id, 'name' => $alb->name, 'description' => $alb->description, 'cover_url' => $alb->cover_url, 'sort_order' => $alb->sort_order, 'is_published' => $alb->is_published, 'song_ids' => $albumSongIds[$alb->id] ?? []] : null];
            }

            if ($total > 0) {
                $cards[] = ['title' => 'Popular', 'sub' => 'Most played', 'url' => route('home', ['view' => 'popular']), 'icon' => '↗', 'tone' => 'album-crimson'];
            }
            if ($user) {
                $recentCount = $user->listeningActivities()->distinct()->count('song_id');
                if ($recentCount > 0) {
                    $cards[] = ['title' => 'Recently played', 'sub' => $label(min($recentCount, 30)), 'url' => route('home', ['view' => 'recent']), 'icon' => '◷', 'tone' => 'album-blue'];
                }
                $favCount = $user->favorites()->count();
                if ($favCount > 0) {
                    $cards[] = ['title' => 'Favorites', 'sub' => $label($favCount), 'url' => route('home', ['view' => 'favorites']), 'icon' => '♥', 'tone' => 'album-rose'];
                }
            }
            if ($total > 0) {
                $cards[] = ['title' => 'Recently added', 'sub' => $label($total), 'url' => route('home', ['view' => 'recently-added']), 'icon' => '✦', 'tone' => 'album-amber'];
            }
            if ($user) {
                foreach ($user->playlists()->withCount('songs')->orderBy('name')->limit(6)->get() as $pl) {
                    $cards[] = ['title' => $pl->name, 'sub' => 'Playlist · '.$label($pl->songs_count), 'url' => route('home', ['view' => 'playlist', 'playlist' => $pl->id]), 'icon' => '♫', 'tone' => 'album-green', 'cover' => $pl->cover_path ? asset('storage/'.$pl->cover_path).'?v='.$pl->updated_at?->timestamp : null];
                }
            }
            $perCategory = Song::published()->selectRaw('category_id, COUNT(*) as c')->groupBy('category_id')->pluck('c', 'category_id');
            $tones = ['album-peach', 'album-coral', 'album-gold', 'album-green', 'album-blue', 'album-rose'];
            foreach (Category::orderBy('name')->get() as $i => $cat) {
                $n = (int) ($perCategory[$cat->id] ?? 0);
                if ($n > 0) {
                    $cards[] = ['title' => $cat->name, 'sub' => $label($n), 'url' => route('home', ['category' => $cat->slug]), 'icon' => '♫', 'tone' => $tones[$i % count($tones)]];
                }
            }

            $cards = array_values(array_filter($cards, fn ($c) => str_contains($c['url'], 'view=album')));
            $shelves = ($cards || $isAdmin) ? [['title' => 'Jump back in', 'cards' => array_slice($cards, 0, 20)]] : [];
        }

        return view('dashboard', [
            'shelves' => $shelves,
            'songs' => $songs->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'playlists' => $user?->playlists()->withCount('songs')->orderBy('name')->get() ?? collect(),
            'playlist' => $playlist,
            'album' => $album,
            'adminSongs' => $isAdmin ? Song::orderBy('title')->get(['id', 'title', 'artist']) : collect(),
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
