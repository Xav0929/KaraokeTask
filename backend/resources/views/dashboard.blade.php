@extends('layouts.app')

@section('title', 'Song library')

@section('content')
<section class="welcome-row">
    <div>
        <div class="eyebrow"><span class="eyebrow-dot"></span>YOUR STAGE IS READY</div>
        <h1>Find your <span>next song.</span></h1>
        <p>Pick a favorite, warm up those vocals, and make tonight yours.</p>
    </div>
    <div class="welcome-date"><span>YOUR KARAOKE NIGHT</span><strong>Make it a night to remember.</strong></div>
</section>

<section class="hero-banner">
    <div class="hero-art" role="img" aria-label="Violet lights on a karaoke stage"></div>
    <div class="hero-copy">
        <div class="hero-kicker">✦ &nbsp; TONIGHT'S SPOTLIGHT</div>
        <h2>Big chorus.<br>Bigger memories.</h2>
        <p>Find the songs everyone knows by heart.</p>
        <a class="hero-button" href="#song-library">Explore the collection <span aria-hidden="true">→</span></a>
    </div>
    <div class="hero-index"><span>01</span><i></i><span>03</span></div>
</section>

<section class="quick-stats" aria-label="Your karaoke stats">
    <div class="stat-item"><div class="stat-icon coral-icon">♫</div><div><span>CATALOG SONGS</span><strong>{{ number_format($songs->total()) }} <small>ready to sing</small></strong></div></div>
    <div class="stat-item"><div class="stat-icon lilac-icon">≡</div><div><span>YOUR QUEUE</span><strong>{{ $queue->count() }} <small>{{ Str::plural('song', $queue->count()) }} up next</small></strong></div></div>
    <div class="stat-item"><div class="stat-icon gold-icon">♡</div><div><span>YOUR FAVORITES</span><strong>{{ count($favoriteIds) }} <small>songs saved</small></strong></div></div>
    <a class="stat-action" href="{{ $songs->first() ? route('songs.show', $songs->first()) : route('home') }}"><span class="stat-action-icon">↗</span><span><strong>Sing on this device</strong><small>Open the karaoke player</small></span><span aria-hidden="true">→</span></a>
</section>

<div class="content-grid" id="song-library">
    <section class="library-section">
        <div class="section-heading">
            <div>
                <div class="eyebrow muted-eyebrow">{{ $view === 'favorites' ? 'YOUR SAVED SONGS' : ($view === 'recent' ? 'YOUR LISTENING HISTORY' : ($view === 'playlist' ? 'YOUR SETLIST' : 'MADE FOR YOUR NEXT MIC DROP')) }}</div>
                <h2>{{ $view === 'favorites' ? 'Your favorites' : ($view === 'recent' ? 'Recently played' : ($view === 'playlist' ? ($playlist?->name ?? 'Your playlist') : 'Browse songs')) }}</h2>
            </div>
            <span class="result-count">{{ $songs->total() }} {{ Str::plural('song', $songs->total()) }}</span>
        </div>
        <div class="category-row" aria-label="Song categories">
            <a class="category-chip {{ !$selectedCategory ? 'category-selected' : '' }}" href="{{ route('home', ['view' => $view, 'q' => $search]) }}">All songs</a>
            @foreach($categories as $category)
                <a class="category-chip {{ $selectedCategory === $category->slug ? 'category-selected' : '' }}" href="{{ route('home', ['view' => $view, 'category' => $category->slug, 'q' => $search]) }}">{{ $category->name }}</a>
            @endforeach
        </div>
        <div class="table-heading"><span>SONG</span><span>GENRE</span><span>LENGTH</span><span class="sr-only">Actions</span></div>
        <div class="song-list">
            @forelse($songs as $index => $song)
                @php($cover = ['album-peach', 'album-violet', 'album-amber', 'album-blue', 'album-rose', 'album-green', 'album-coral', 'album-gold'][$index % 8])
                <article class="song-row">
                    <a class="album-art {{ $cover }}" href="{{ route('songs.show', $song) }}" aria-label="Play {{ $song->title }}"><span class="album-glyph">♫</span><span class="album-play">▶</span></a>
                    <div class="song-title-cell"><a href="{{ route('songs.show', $song) }}"><strong>{{ $song->title }}</strong></a><span>{{ $song->artist }}</span></div>
                    <span class="song-mood">{{ $song->category?->name ?? 'Karaoke' }}</span>
                    <span class="song-length">{{ $song->duration_seconds ? gmdate('i:s', $song->duration_seconds) : '—' }}</span>
                    <div class="song-actions">
                        @auth
                            @if(in_array($song->id, $favoriteIds))
                                <form method="post" action="{{ route('songs.unfavorite', $song) }}">@csrf @method('DELETE')<button class="icon-button favorite-button is-favorite" aria-label="Remove {{ $song->title }} from favorites">♥</button></form>
                            @else
                                <form method="post" action="{{ route('songs.favorite', $song) }}">@csrf<button class="icon-button favorite-button" aria-label="Add {{ $song->title }} to favorites">♡</button></form>
                            @endif
                            <form method="post" action="{{ route('songs.queue', $song) }}">@csrf<button class="icon-button add-button" aria-label="Add {{ $song->title }} to queue">+</button></form>
                            @if($playlist)
                                <form method="post" action="{{ route('playlists.songs.add', [$playlist, $song]) }}">@csrf<button class="icon-button playlist-add-button" aria-label="Add {{ $song->title }} to playlist">≡</button></form>
                            @endif
                        @endauth
                    </div>
                </article>
            @empty
                <div class="empty-state"><strong>No songs found</strong><span>{{ $view === 'discover' ? 'An administrator can add songs with verified rights.' : 'Try another search or browse the catalog.' }}</span></div>
            @endforelse
        </div>
        <div class="pagination">{{ $songs->links() }}</div>
    </section>

    <aside class="right-rail">
        <section class="queue-card">
            <div class="queue-heading"><div><span class="card-kicker">UP NEXT</span><h3>Tonight's queue <span>{{ $queue->count() }}</span></h3></div><a class="icon-button" href="{{ route('queue') }}" aria-label="Manage queue">···</a></div>
            @auth
                @forelse($queue->take(5) as $item)
                    <div class="queue-item">
                        <span class="queue-number">{{ str_pad((string) $item->position, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="queue-thumb">♫</span>
                        <div class="queue-item-copy"><strong>{{ $item->song->title }}</strong><span>{{ $item->song->artist }}</span></div>
                        <form method="post" action="{{ route('queue.remove', $item) }}">@csrf @method('DELETE')<button class="icon-button queue-remove" aria-label="Remove {{ $item->song->title }} from queue">×</button></form>
                    </div>
                @empty
                    <div class="queue-empty">Your queue is clear. Add a song to keep the night going.</div>
                @endforelse
                <a class="queue-add-button" href="#song-library">＋ Add a song</a>
            @else
                <div class="queue-empty">Sign in to save your queue across devices.</div>
                <a class="queue-add-button" href="{{ route('login') }}">Sign in to continue</a>
            @endauth
        </section>

        <section class="shared-room-card">
            <div class="shared-room-heading"><span class="room-hint-icon">♫</span><div><span class="card-kicker">SING TOGETHER</span><h3>Ready for the spotlight?</h3></div></div>
            <p class="shared-room-description">Your queue, favorites, and playlists are shared with the mobile app when you sign in.</p>
            @guest<a class="room-primary-button" href="{{ route('register') }}">Create your account →</a>@endguest
            @auth<a class="room-primary-button" href="{{ route('account') }}">Manage your account →</a>@endauth
        </section>
    </aside>
</div>
@endsection
