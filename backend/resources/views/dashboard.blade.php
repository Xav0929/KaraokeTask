@extends('layouts.app')

@php
    $pageTitle = match ($view) {
        'popular' => 'Popular',
        'recently-added' => 'Recently added',
        'favorites' => 'Favorites',
        'recent' => 'Recently played',
        'playlist' => $playlist?->name ?? 'Playlists',
        default => 'Song library',
    };
    $hasFilters = $search !== '' || (bool) $selectedCategory;
    $featuredSong = ($view === 'discover' && ! $hasFilters && $songs->currentPage() === 1) ? $songs->first() : null;
    $activeCategoryName = $selectedCategory
        ? $categories->firstWhere('slug', $selectedCategory)?->name
        : null;
@endphp

@section('title', $pageTitle)

@section('content')
<header class="library-header">
    <div class="library-header-main">
        <h1>{{ $pageTitle }}</h1>
        <span class="result-count">{{ number_format($songs->total()) }} {{ Str::plural('song', $songs->total()) }}</span>
    </div>
    @if($hasFilters)
        <div class="active-filters">
            @if($search !== '')
                <span class="filter-pill">Search: “{{ $search }}”</span>
            @endif
            @if($activeCategoryName)
                <span class="filter-pill">Category: {{ $activeCategoryName }}</span>
            @endif
            <a class="filter-clear" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id])) }}">Clear filters</a>
        </div>
    @endif
</header>

<nav class="category-row" aria-label="Filter by category">
    <a class="category-chip {{ ! $selectedCategory ? 'category-selected' : '' }}" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id, 'q' => $search])) }}">All</a>
    @foreach($categories as $category)
        <a class="category-chip {{ $selectedCategory === $category->slug ? 'category-selected' : '' }}" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id, 'category' => $category->slug, 'q' => $search])) }}">{{ $category->name }}</a>
    @endforeach
</nav>

@if($featuredSong)
    <section class="featured-song" aria-label="Featured song">
        <a class="featured-song-art album-violet" href="{{ route('songs.show', $featuredSong) }}" aria-label="Play {{ $featuredSong->title }}">
            <span class="album-glyph" aria-hidden="true">♫</span>
            <span class="album-play" aria-hidden="true">▶</span>
        </a>
        <div class="featured-song-info">
            <span class="featured-label">Featured</span>
            <h2><a href="{{ route('songs.show', $featuredSong) }}">{{ $featuredSong->title }}</a></h2>
            <p>
                {{ $featuredSong->artist }}
                @if($featuredSong->category)
                    · {{ $featuredSong->category->name }}
                @endif
                @if($featuredSong->duration_seconds)
                    · {{ gmdate('i:s', $featuredSong->duration_seconds) }}
                @endif
            </p>
        </div>
        <div class="featured-song-actions">
            <a class="button" href="{{ route('songs.show', $featuredSong) }}">Play</a>
            @auth
                <form method="post" action="{{ route('songs.queue', $featuredSong) }}">
                    @csrf
                    <button class="button button-outline" type="submit">+ Queue</button>
                </form>
            @endauth
        </div>
    </section>
@endif

<div class="content-grid @guest content-grid-single @endguest" id="song-library">
    <section class="library-section" aria-label="{{ $pageTitle }}">
        @if($songs->isNotEmpty())
            <div class="table-heading" aria-hidden="true">
                <span>Song</span>
                <span>Genre</span>
                <span>Length</span>
                <span class="sr-only">Actions</span>
            </div>
        @endif
        <div class="song-list">
            @forelse($songs as $index => $song)
                @php($cover = ['album-peach', 'album-violet', 'album-amber', 'album-blue', 'album-rose', 'album-green', 'album-coral', 'album-gold'][$index % 8])
                <article class="song-row">
                    <a class="album-art {{ $cover }}" href="{{ route('songs.show', $song) }}" aria-label="Play {{ $song->title }}">
                        <span class="album-glyph" aria-hidden="true">♫</span>
                        <span class="album-play" aria-hidden="true">▶</span>
                    </a>
                    <div class="song-title-cell">
                        <a href="{{ route('songs.show', $song) }}"><strong>{{ $song->title }}</strong></a>
                        <span>{{ $song->artist }}</span>
                    </div>
                    <span class="song-mood">{{ $song->category?->name ?? 'General' }}</span>
                    <span class="song-length">{{ $song->duration_seconds ? gmdate('i:s', $song->duration_seconds) : '—' }}</span>
                    <div class="song-actions">
                        @auth
                            @if(in_array($song->id, $favoriteIds))
                                <form method="post" action="{{ route('songs.unfavorite', $song) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="icon-button favorite-button is-favorite" type="submit" aria-label="Remove {{ $song->title }} from favorites" title="Remove from favorites">♥</button>
                                </form>
                            @else
                                <form method="post" action="{{ route('songs.favorite', $song) }}">
                                    @csrf
                                    <button class="icon-button favorite-button" type="submit" aria-label="Add {{ $song->title }} to favorites" title="Add to favorites">♡</button>
                                </form>
                            @endif
                            <form method="post" action="{{ route('songs.queue', $song) }}">
                                @csrf
                                <button class="icon-button add-button" type="submit" aria-label="Add {{ $song->title }} to queue" title="Add to queue">+</button>
                            </form>
                            @if($playlist)
                                <form method="post" action="{{ route('playlists.songs.add', [$playlist, $song]) }}">
                                    @csrf
                                    <button class="icon-button playlist-add-button" type="submit" aria-label="Add {{ $song->title }} to {{ $playlist->name }}" title="Add to playlist">≡</button>
                                </form>
                            @endif
                        @endauth
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    @if($hasFilters)
                        <strong>No matching songs</strong>
                        <span>Try a different search term or clear your active filters.</span>
                        <a class="button button-outline button-small" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id])) }}">Clear filters</a>
                    @elseif($view === 'favorites')
                        <strong>No favorites yet</strong>
                        <span>Use the heart icon on any song to save it here.</span>
                        <a class="button button-outline button-small" href="{{ route('home') }}">Browse songs</a>
                    @elseif($view === 'recent')
                        <strong>No listening history yet</strong>
                        <span>Songs you play will appear here.</span>
                        <a class="button button-outline button-small" href="{{ route('home') }}">Browse songs</a>
                    @elseif($view === 'playlist')
                        <strong>No songs in this playlist</strong>
                        <span>Select a playlist from the sidebar or browse the song library.</span>
                        <a class="button button-outline button-small" href="{{ route('home') }}">Browse songs</a>
                    @else
                        <strong>No songs available yet</strong>
                        <span>Published songs will appear here once added to the catalog.</span>
                        @if(auth()->user()?->role === 'admin')
                            <a class="button button-outline button-small" href="{{ route('admin.index') }}">Add songs in Admin</a>
                        @endif
                    @endif
                </div>
            @endforelse
        </div>
        @if($songs->hasPages())
            <div class="pagination">{{ $songs->links() }}</div>
        @endif
    </section>

    @auth
        <aside class="right-rail" aria-label="Song queue">
            <section class="queue-card">
                <div class="queue-heading">
                    <h2>Up next <span>{{ $queue->count() }}</span></h2>
                    <a class="queue-manage-link" href="{{ route('queue') }}">Manage</a>
                </div>
                @forelse($queue->take(6) as $item)
                    <div class="queue-item">
                        <span class="queue-number">{{ str_pad((string) $item->position, 2, '0', STR_PAD_LEFT) }}</span>
                        <a class="queue-item-copy" href="{{ route('songs.show', $item->song) }}">
                            <strong>{{ $item->song->title }}</strong>
                            <span>{{ $item->song->artist }}</span>
                        </a>
                        <form method="post" action="{{ route('queue.remove', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button class="icon-button queue-remove" type="submit" aria-label="Remove {{ $item->song->title }} from queue" title="Remove from queue">×</button>
                        </form>
                    </div>
                @empty
                    <p class="queue-empty">Your queue is empty. Use + next to any song to add it.</p>
                @endforelse
            </section>
        </aside>
    @endauth
</div>
@endsection
