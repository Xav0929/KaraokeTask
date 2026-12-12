<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Awitify') · Awitify</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="{{ request()->routeIs('login', 'register') ? 'auth-page' : 'app-page' }}">
<div class="app-shell">
    @unless(request()->routeIs('login', 'register'))
        @php $isAdminUser = auth()->check() && auth()->user()->role === 'admin'; @endphp
        <aside class="sidebar" id="app-sidebar" aria-label="Sidebar navigation">
            <div class="sidebar-header">
                <a class="brand" href="{{ route('home') }}" aria-label="Awitify home">
                    <img class="brand-logo" src="{{ asset('images/awitify-icon.png') }}" alt="" width="36" height="36">
                    <span class="brand-name">awit<span>ify</span></span>
                </a>
                <button class="drawer-close" type="button" aria-label="Close navigation menu" data-drawer-close>✕</button>
            </div>
            <div class="sidebar-label">Library</div>
            <nav class="primary-nav" aria-label="Main navigation">
                @if($isAdminUser)
                    <a class="nav-item {{ request()->routeIs('admin.dashboard') ? 'nav-active' : '' }}" href="{{ route('admin.dashboard') }}"><span class="nav-symbol" aria-hidden="true">◇</span><span>Admin dashboard</span></a>
                @endif
                <a class="nav-item {{ request()->routeIs('home') && request('view', 'discover') === 'discover' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'discover']) }}"><span class="nav-symbol" aria-hidden="true">⌕</span><span>Discover</span></a>
                @unless($isAdminUser)<a class="nav-item {{ request('view') === 'popular' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'popular']) }}"><span class="nav-symbol" aria-hidden="true">↗</span><span>Popular</span></a>
                <a class="nav-item {{ request('view') === 'recently-added' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'recently-added']) }}"><span class="nav-symbol" aria-hidden="true">✦</span><span>Recently added</span></a>@endunless
                @auth

                    @unless($isAdminUser)<a class="nav-item {{ request('view') === 'favorites' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'favorites']) }}"><span class="nav-symbol" aria-hidden="true">♡</span><span>Favorites</span></a>
                    <a class="nav-item {{ request('view') === 'recent' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'recent']) }}"><span class="nav-symbol" aria-hidden="true">◷</span><span>Recently played</span></a>@endunless
                    @if($isAdminUser)
                        <a class="nav-item {{ request()->routeIs('admin.index') ? 'nav-active' : '' }}" href="{{ route('admin.index') }}"><span class="nav-symbol" aria-hidden="true">⚙</span><span>Library control</span></a>
                    @endif
                    <a class="nav-item {{ request()->routeIs('account') ? 'nav-active' : '' }}" href="{{ route('account') }}"><span class="nav-symbol" aria-hidden="true">○</span><span>Account settings</span></a>

                @endauth
            </nav>
            @auth
                @if(isset($playlists) && ! $isAdminUser)
                    <div class="sidebar-divider"></div>
                    <div class="playlist-heading">
                        <span class="sidebar-label">Playlists</span>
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
                        <a class="playlist-link {{ $playlist?->id === $item->id ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'playlist', 'playlist' => $item->id]) }}"><span aria-hidden="true">♫</span>{{ $item->name }}<small>{{ $item->songs_count }}</small></a>
                    @endforeach
                    @if($playlists->count() > 5)
                        <a class="playlist-view-all" href="{{ route('home', ['view' => 'playlist']) }}">All playlists →</a>
                    @endif
                @endif
            @endauth
            <div class="sidebar-spacer"></div>
            @auth
                <div class="profile-row">
                    <div class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                    <div class="profile-copy">
                        <a href="{{ route('account') }}"><strong>{{ auth()->user()->name }}</strong><span>Account settings</span></a>
                    </div>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="icon-button" type="submit" aria-label="Sign out" title="Sign out">↗</button>
                    </form>
                </div>
            @endauth
        </aside>
        <div class="drawer-backdrop" data-drawer-backdrop hidden></div>
    @endunless

    <section class="main-panel">
        @unless(request()->routeIs('login', 'register'))
            <header class="topbar">
                <div class="topbar-start">
                    <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="app-sidebar" data-drawer-open>☰</button>
                    <a class="mobile-brand" href="{{ route('home') }}" aria-label="Awitify home">
                        <img class="brand-logo" src="{{ asset('images/awitify-icon.png') }}" alt="" width="30" height="30">
                        <span class="brand-name">awit<span>ify</span></span>
                    </a>
                    <div class="breadcrumbs"><a href="{{ route('home') }}">Library</a><span aria-hidden="true">/</span><strong>@yield('title', 'Song library')</strong></div>
                </div>
                <div class="topbar-actions">
                    <form class="search-box" method="get" action="{{ route('home') }}" role="search">
                        @if(request()->routeIs('home') && request()->filled('view'))
                            <input type="hidden" name="view" value="{{ request('view') }}">
                        @endif
                        @if(request()->routeIs('home') && request()->filled('playlist'))
                            <input type="hidden" name="playlist" value="{{ request('playlist') }}">
                        @endif
                        @if(request()->routeIs('home') && request()->filled('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                        @endif
                        <label class="sr-only" for="global-song-search">Search songs or artists</label>
                        <span aria-hidden="true">⌕</span>
                        <input id="global-song-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search songs or artists">
                        <button type="submit">Search</button>
                    </form>
                    @guest
                        <div class="auth-entry-links">
                            <a href="{{ route('login') }}">Sign in</a>
                            <a href="{{ route('register') }}">Register</a>
                        </div>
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
            <footer class="site-footer">
                <span>Awitify</span>
                <span>Licensed and verified karaoke library</span>
            </footer>
        @endunless
    </section>
</div>
@unless(request()->routeIs('login', 'register'))
    <div class="gp gp--hidden" id="gp" data-kind="none" data-songs-url="{{ url('/songs') }}" data-next-url="{{ route('queue.next') }}" aria-label="Music player">
        <div class="gp-stage" id="gp-stage">
            <button type="button" class="gp-minimize" id="gp-minimize" aria-label="Minimize player">⌄</button>
            <a class="gp-credit" id="gp-credit" href="#" target="_blank" rel="noopener noreferrer" hidden></a>
            <div class="gp-lyrics" aria-live="polite">
                <p class="gp-line gp-prev" id="gp-prev"></p>
                <p class="gp-line gp-current" id="gp-current">♪</p>
                <p class="gp-line gp-next" id="gp-next"></p>
            </div>
        </div>
        <div class="gp-video" id="gp-video"><div id="gp-yt"></div></div>
        <audio id="gp-audio" preload="metadata"></audio>
        <div class="gp-bar">
            <button type="button" class="gp-info" id="gp-info" aria-label="Open player">
                <span class="gp-art" aria-hidden="true">♫</span>
                <span class="gp-text"><strong id="gp-title"></strong><small id="gp-artist"></small></span>
            </button>
            <div class="gp-controls">
                <button type="button" id="gp-play" aria-label="Play or pause">▶</button>
                <button type="button" id="gp-next-btn" aria-label="Next song">⏭</button>
            </div>
            <div class="gp-progress">
                <span id="gp-time">0:00</span>
                <input type="range" id="gp-seek" min="0" max="1000" value="0" aria-label="Seek">
                <span id="gp-dur">0:00</span>
            </div>
            <input type="range" id="gp-vol" min="0" max="100" value="80" aria-label="Volume">
            <button type="button" id="gp-full" aria-label="Fullscreen">⛶</button>
            <button type="button" id="gp-expand" aria-label="Expand player">⌃</button>
            <button type="button" id="gp-close" aria-label="Close player">✕</button>
        </div>
    </div>
@endunless
<script src="{{ asset('js/app.js') }}" defer></script>
@unless(request()->routeIs('login', 'register'))
    <script src="{{ asset('js/nav.js') }}" defer></script>
    <script src="{{ asset('js/gp.js') }}" defer></script>
@endunless
@stack('scripts')
</body>
</html>
