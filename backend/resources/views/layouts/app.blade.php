<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Singalong') · Singalong</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="{{ request()->routeIs('login', 'register') ? 'auth-page' : 'app-page' }}">
<div class="app-shell">
    @unless(request()->routeIs('login', 'register'))
        <aside class="sidebar" id="app-sidebar" aria-label="Sidebar navigation">
            <div class="sidebar-header">
                <a class="brand" href="{{ route('home') }}" aria-label="Singalong home">
                    <span class="brand-mark">♫</span>
                    <span>singalong<span class="brand-period">.</span></span>
                </a>
                <button class="drawer-close" type="button" aria-label="Close navigation menu" data-drawer-close>✕</button>
            </div>
            <div class="sidebar-label">YOUR SPACE</div>
            <nav class="primary-nav" aria-label="Main navigation">
                <a class="nav-item {{ request()->routeIs('home') && request('view', 'discover') === 'discover' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'discover']) }}"><span class="nav-symbol">⌕</span><span>Discover</span></a>
                <a class="nav-item {{ request('view') === 'popular' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'popular']) }}"><span class="nav-symbol">↗</span><span>Popular</span></a>
                <a class="nav-item {{ request('view') === 'recently-added' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'recently-added']) }}"><span class="nav-symbol">✦</span><span>Recently added</span></a>
                @auth
                    <a class="nav-item {{ request('view') === 'playlist' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'playlist', 'playlist' => isset($playlists) ? request('playlist', $playlists->first()?->id) : null]) }}"><span class="nav-symbol">♫</span><span>My playlists</span></a>
                    <a class="nav-item {{ request('view') === 'favorites' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'favorites']) }}"><span class="nav-symbol">♡</span><span>Favorites</span></a>
                    <a class="nav-item {{ request('view') === 'recent' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'recent']) }}"><span class="nav-symbol">◷</span><span>Recently played</span></a>
                    <a class="nav-item {{ request()->routeIs('queue') ? 'nav-active' : '' }}" href="{{ route('queue') }}"><span class="nav-symbol">≡</span><span>Song queue</span></a>
                    <a class="nav-item {{ request()->routeIs('account') ? 'nav-active' : '' }}" href="{{ route('account') }}"><span class="nav-symbol">○</span><span>Account settings</span></a>
                    @if(auth()->user()->role === 'admin')
                        <a class="nav-item {{ request()->routeIs('admin.*') ? 'nav-active' : '' }}" href="{{ route('admin.index') }}"><span class="nav-symbol">◇</span><span>Admin dashboard</span></a>
                    @endif
                @endauth
            </nav>
            @auth
                @isset($playlists)
                    <div class="sidebar-divider"></div>
                    <div class="playlist-heading">
                        <span class="sidebar-label">YOUR PLAYLISTS</span>
                        <details class="playlist-create-toggle" @if($errors->has('name')) open @endif>
                            <summary aria-label="Create playlist" title="Create playlist">+</summary>
                            <form class="playlist-create-form" method="post" action="{{ route('playlists.store') }}">
                                @csrf
                                <label class="sr-only" for="sidebar-new-playlist">New playlist name</label>
                                <input id="sidebar-new-playlist" name="name" value="{{ old('name') }}" maxlength="80" placeholder="Playlist name" required>
                                <button type="submit" aria-label="Save playlist">✓</button>
                            </form>
                        </details>
                    </div>
                    @foreach($playlists->take(5) as $item)
                        <a class="playlist-link {{ $playlist?->id === $item->id ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'playlist', 'playlist' => $item->id]) }}"><span>♫</span>{{ $item->name }}<small>{{ $item->songs_count }}</small></a>
                    @endforeach
                    @if($playlists->count() > 5)
                        <a class="playlist-view-all" href="{{ route('home', ['view' => 'playlist']) }}">View all playlists →</a>
                    @endif
                @endisset
            @endauth
            <div class="sidebar-spacer"></div>
            <div class="profile-row">
                <div class="profile-avatar">{{ auth()->check() ? mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) : 'G' }}</div>
                <div class="profile-copy">
                    @auth
                        <a href="{{ route('account') }}"><strong>{{ auth()->user()->name }}</strong><span>Account settings</span></a>
                    @else
                        <strong>Guest singer</strong><span><a href="{{ route('login') }}">Sign in</a> · <a href="{{ route('register') }}">Register</a></span>
                    @endauth
                </div>
                @auth
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="icon-button" type="submit" aria-label="Sign out">↗</button></form>
                @endauth
            </div>
        </aside>
        <div class="drawer-backdrop" data-drawer-backdrop hidden></div>
    @endunless

    <section class="main-panel">
        @unless(request()->routeIs('login', 'register'))
            <header class="topbar">
                <div class="topbar-start">
                    <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="app-sidebar" data-drawer-open>☰</button>
                    <a class="mobile-brand" href="{{ route('home') }}" aria-label="Singalong home">
                        <span class="brand-mark">♫</span>
                        <span>singalong<span class="brand-period">.</span></span>
                    </a>
                    <div class="breadcrumbs"><a href="{{ route('home') }}">Home</a><span> / </span><strong>@yield('title', 'Discover')</strong></div>
                </div>
            <div class="topbar-actions">
                <form class="search-box" method="get" action="{{ route('home') }}">
                    <label class="sr-only" for="global-song-search">Search songs</label>
                    <span aria-hidden="true">⌕</span>
                    <input id="global-song-search" name="q" value="{{ request('q') }}" placeholder="Search songs, artists...">
                    <button type="submit">Search</button>
                </form>
                @guest
                    <div class="auth-entry-links"><a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Join free</a></div>
                @endguest
            </div>
            </header>
        @endunless
        <main class="{{ request()->routeIs('login', 'register') ? 'auth-page-main' : 'page-wrap' }}">
            @unless(request()->routeIs('login', 'register'))
                @if (session('status'))
                    <div class="notice" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="notice notice-error" role="alert">
                        <strong>Please check the form:</strong>
                        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
            @endunless
            @yield('content')
        </main>
        @unless(request()->routeIs('login', 'register'))
            <footer class="site-footer"><span>Singalong Karaoke</span><span>Use only original, public-domain, or properly licensed tracks and lyrics.</span></footer>
        @endunless
    </section>
</div>
@unless(request()->routeIs('login', 'register'))
    <script src="{{ asset('js/nav.js') }}" defer></script>
@endunless
@stack('scripts')
</body>
</html>
