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
<style>
    .main-panel { display: flex; flex-direction: row; align-items: stretch; min-width: 0; }
    .center-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .topbar { justify-content: flex-start; padding-top: 22px !important; padding-bottom: 18px !important; background: linear-gradient(180deg, rgba(255,255,255,.03), transparent); }
    .topbar-actions .search-box { height: 48px; border-radius: 999px !important; padding: 0 6px 0 18px; background: rgba(255,255,255,.05) !important; border: 1px solid rgba(255,255,255,.1) !important; box-shadow: 0 6px 20px rgba(0,0,0,.28); transition: border-color .2s, box-shadow .2s, background .2s; }
    .topbar-actions .search-box:hover { background: rgba(255,255,255,.07) !important; }
    .topbar-actions .search-box:focus-within { border-color: rgba(255,77,106,.65) !important; box-shadow: 0 0 0 4px rgba(255,77,106,.16), 0 6px 20px rgba(0,0,0,.28); background: rgba(255,255,255,.08) !important; }
    .topbar-actions .search-box input[type="search"] { background: transparent !important; border: 0 !important; outline: 0 !important; box-shadow: none !important; font-size: 15px; }
    .topbar-actions .search-box button { height: 36px; padding: 0 20px; border-radius: 999px !important; background: linear-gradient(135deg, #ff4d6a, #dc0a2d) !important; color: #fff !important; font-weight: 600; border: 0 !important; transition: filter .2s, transform .1s; }
    .topbar-actions .search-box button:hover { filter: brightness(1.12); }
    .topbar-actions .search-box button:active { transform: scale(.97); }
    .topbar-actions { flex: 1; margin: 0; }
    .topbar-actions .search-box { width: 100%; max-width: none; }
    .rail-col { width: 340px; flex: none; padding: 24px 20px; border-left: 1px solid rgba(255,255,255,.08); display: flex; flex-direction: column; gap: 16px; position: sticky; top: 0; height: 100vh; overflow-y: auto; align-self: flex-start; }
    .rail-col .right-rail { position: static; width: auto; max-width: none; display: flex; flex-direction: column; gap: 16px; }
    .content-grid { grid-template-columns: 1fr !important; }
    .rail-col { padding: 14px; gap: 10px; overflow: hidden !important; }
    .pl-toggle { cursor: pointer; user-select: none; display: flex; align-items: center; gap: 8px; }
    .pl-toggle { line-height: 1; }
    .pl-chev { width: 24px; height: 24px; flex: none; margin-left: 2px; border-radius: 50%; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12); display: inline-flex; align-items: center; justify-content: center; font-size: 0; color: #c9c9d1; transition: background .2s, color .2s, border-color .2s; }
    .pl-chev::before { content: ""; width: 6px; height: 6px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(45deg) translate(-1px, -1px); transition: transform .2s; }
    .pl-toggle:hover .pl-chev { background: rgba(255,77,106,.18); border-color: rgba(255,77,106,.5); color: #ff4d6a; }
    .pl-collapsed .pl-chev::before { transform: rotate(-45deg) translate(-1px, -1px); }
    .pl-collapsed .pl-chev { background: rgba(255,77,106,.14); color: #ff4d6a; }
    .pl-collapsed .playlist-scroll { display: none !important; }
    .pl-collapsed .rail-col .right-rail > .queue-card:has(.playlist-scroll) { flex: none !important; min-height: 0 !important; }
    html body .rail-col .right-rail > .queue-card:has(.queue-scroll) { display: none !important; }
    .upnext-bar { padding: 18px 40px 0; }
    .upnext-bar + .topbar { padding-top: 14px !important; }
    .upnext-bar .queue-card { display: flex; align-items: center; gap: 16px; padding: 10px 14px !important; border-radius: 14px; }
    .upnext-bar .queue-heading { flex: none; display: flex; align-items: center; gap: 12px; margin: 0; }
    .upnext-bar .queue-heading h2 { font-size: 15px; margin: 0; white-space: nowrap; }
    .upnext-bar .queue-scroll { flex: 1; min-width: 0; display: flex; gap: 8px; max-height: none !important; overflow-x: auto; overflow-y: hidden !important; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.25) transparent; }
    .upnext-bar .queue-item { flex: none; width: 210px; margin: 0; padding: 6px 10px; border: 1px solid rgba(255,255,255,.08); border-radius: 10px; background: rgba(255,255,255,.04); }
    .upnext-bar .queue-item-copy { min-width: 0; }
    .upnext-bar .queue-item-copy strong, .upnext-bar .queue-item-copy span { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .upnext-bar .queue-empty { margin: 0; font-size: 13px; }
    .upnext-bar { padding: 20px 40px 0 !important; }
    .upnext-bar .queue-card { gap: 18px !important; padding: 12px 16px !important; border-radius: 16px !important; background: linear-gradient(135deg, rgba(255,255,255,.06), rgba(255,255,255,.02)) !important; border: 1px solid rgba(255,255,255,.09) !important; box-shadow: 0 8px 24px rgba(0,0,0,.28); }
    .upnext-bar .queue-heading { gap: 12px !important; padding-right: 18px; border-right: 1px solid rgba(255,255,255,.1); }
    .upnext-bar .queue-heading h2 { display: flex; align-items: center; gap: 8px; font-size: 12px !important; font-weight: 700; text-transform: uppercase; letter-spacing: .14em; color: #b9b9c4; }
    .upnext-bar .queue-manage-link { font-size: 12px; font-weight: 600; padding: 6px 14px; border-radius: 999px; border: 1px solid rgba(255,77,106,.4); background: rgba(255,77,106,.1); color: #ff4d6a; cursor: pointer; transition: background .2s, color .2s; }
    .upnext-bar .queue-manage-link:hover { background: #ff4d6a; color: #fff; }
    .upnext-bar .queue-scroll { counter-reset: up; gap: 10px !important; padding: 2px 0 6px; align-items: stretch; }
    .upnext-bar .queue-item { counter-increment: up; display: flex; align-items: center; gap: 10px; width: 230px !important; padding: 8px 10px 8px 8px !important; border-radius: 12px !important; background: rgba(255,255,255,.05) !important; border: 1px solid rgba(255,255,255,.08) !important; transition: transform .15s, border-color .15s, background .15s; }
    .upnext-bar .queue-item::before { content: counter(up); flex: none; width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,.08); color: #d4d4dc; font-size: 13px; font-weight: 700; }
    .upnext-bar .queue-item:first-child { border-color: rgba(255,77,106,.45) !important; background: rgba(255,77,106,.08) !important; }
    .upnext-bar .queue-item:first-child::before { background: linear-gradient(135deg, #ff4d6a, #dc0a2d); color: #fff; }
    .upnext-bar .queue-item:hover { transform: translateY(-1px); background: rgba(255,255,255,.09) !important; }
    .upnext-bar .queue-item-copy { flex: 1; min-width: 0; }
    .upnext-bar .queue-item-copy strong { font-size: 13px; font-weight: 600; }
    .upnext-bar .queue-item-copy span { font-size: 11.5px; color: #9a9aa6; }
    .upnext-bar .queue-remove { flex: none; opacity: .45; transition: opacity .15s; }
    .upnext-bar .queue-item:hover .queue-remove { opacity: 1; }
    .upnext-bar .queue-empty { color: #9a9aa6; }
    @media (max-width: 820px) {
        .upnext-bar { padding: 14px 16px 0 !important; }
        .upnext-bar .queue-card { flex-direction: column; align-items: stretch; }
        .upnext-bar .queue-heading { border-right: 0; padding-right: 0; justify-content: space-between; }
    }
    .shelf { margin: 12px 0 2px; }
    .shelf .shelf-art img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .shelf .shelf-head { margin-bottom: 6px; }
    .shelf .shelf-head h2 { font-size: 17px; }
    .shelf .shelf-nav button { width: 26px; height: 26px; font-size: 16px; }
    .shelf .shelf-track { gap: 10px; align-items: flex-start; padding: 2px 2px 8px; }
    .shelf .shelf-card { flex: 0 0 128px !important; width: 128px !important; min-width: 128px !important; max-width: 128px !important; box-sizing: border-box; overflow: hidden; padding: 8px; border-radius: 12px; }
    .shelf .shelf-art { width: 100%; aspect-ratio: 1 / 1; height: auto; font-size: 30px; margin-bottom: 8px; border-radius: 8px; }
    .shelf .shelf-card strong { font-size: 13px; line-height: 1.3; }
    .shelf .shelf-sub { font-size: 11.5px; }
    .shelf .shelf-play { width: 32px; height: 32px; font-size: 12px; right: 6px; bottom: 6px; }
    .shelf-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .shelf-head h2 { font-size: 20px; margin: 0; }
    .shelf-nav { display: flex; gap: 6px; }
    .shelf-nav button { width: 30px; height: 30px; border-radius: 50%; border: 1px solid rgba(255,255,255,.12); background: rgba(255,255,255,.06); color: #fff; font-size: 18px; line-height: 1; cursor: pointer; transition: background .2s; }
    .shelf-nav button:hover { background: rgba(255,77,106,.25); }
    .shelf-track { display: flex; gap: 14px; overflow-x: auto; scroll-snap-type: x proximity; padding: 4px 2px 12px; scrollbar-width: none; }
    .shelf-track::-webkit-scrollbar { display: none; }
    .shelf-card { flex: 0 0 158px; scroll-snap-align: start; display: block; padding: 12px; border-radius: 14px; background: rgba(255,255,255,.04); color: inherit; text-decoration: none; transition: background .2s, transform .2s; }
    .shelf-card:hover { background: rgba(255,255,255,.09); transform: translateY(-2px); }
    .shelf-art { position: relative; aspect-ratio: 1; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 40px; color: #fff; margin-bottom: 10px; overflow: hidden; box-shadow: 0 8px 20px rgba(0,0,0,.35); }
    .shelf-play { position: absolute; right: 8px; bottom: 8px; width: 38px; height: 38px; border-radius: 50%; background: #dc0a2d; color: #fff; font-size: 14px; display: flex; align-items: center; justify-content: center; opacity: 0; transform: translateY(8px); transition: opacity .2s, transform .2s; box-shadow: 0 6px 14px rgba(0,0,0,.4); }
    .shelf-card:hover .shelf-play { opacity: 1; transform: none; }
    .shelf-card strong { display: block; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .shelf-sub { display: block; margin-top: 2px; font-size: 12.5px; color: #9a9aa6; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .queue-scroll { max-height: 220px; overflow-y: auto; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.25) transparent; }
    @media (min-width: 1101px) {
        .rail-col { height: 100vh; }
        .rail-col .right-rail { height: 100%; min-height: 0; display: flex; flex-direction: column; gap: 10px; }
        .rail-col .right-rail > * { flex: none !important; }
        .rail-col .right-rail > .queue-card:has(.playlist-scroll),
        .rail-col .right-rail > .queue-card:has(.queue-scroll) { flex: 1 1 0 !important; min-height: 120px !important; display: flex !important; flex-direction: column !important; overflow: hidden !important; }
        .rail-col .queue-heading { flex: none; }
        .rail-col .playlist-scroll, .rail-col .queue-scroll { flex: 1 1 0 !important; min-height: 0 !important; max-height: none !important; overflow-y: auto !important; }
    }
    .rail-col .right-rail { height: 100%; min-height: 0; }
    .rail-col .right-rail > * { flex: none; }
    .rail-col .right-rail > .queue-card:has(.playlist-scroll) { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; }
    .rail-col .playlist-scroll { max-height: none !important; flex: 1 1 auto; min-height: 84px; }
    @media (max-width: 1100px) {
        .rail-col { overflow: visible !important; }
        .rail-col .right-rail { height: auto; }
        .rail-col .playlist-scroll { max-height: 156px !important; flex: none; }
    }
    .rail-col::-webkit-scrollbar { display: none; }
    .rail-col .right-rail { gap: 10px; }
    .rail-col .right-rail > * { padding: 16px 18px !important; }
    .rail-col .queue-heading { padding: 2px 0; }
    .rail-col .playlist-scroll, .rail-col .queue-scroll { padding-right: 6px; margin-right: -4px; }
    .pl-collapsed .rail-col .right-rail > .queue-card:has(.playlist-scroll) { padding: 18px 18px !important; }
    .rail-col .queue-heading { margin-bottom: 6px; }
    .rail-col .queue-empty { margin: 4px 0; font-size: 13px; }
    .rail-col .playlist-link { padding: 7px 10px; }
    .pl-thumb { width: 28px; height: 28px; flex: none; border-radius: 6px; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; background: rgba(255,255,255,.08); }
    .pl-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .playlist-scroll { max-height: 156px; overflow-y: auto; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.25) transparent; padding-right: 2px; }
    .playlist-scroll::-webkit-scrollbar { width: 5px; }
    .playlist-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.25); border-radius: 4px; }
    @media (max-width: 1100px) {
        .main-panel { flex-direction: column; }
        .rail-col { width: auto; height: auto; position: static; border-left: 0; padding: 0 20px 20px; }
    }
</style>
<script>
(function () {
    var k = 'plCollapsed';
    try { if (localStorage.getItem(k) === '1') document.documentElement.classList.add('pl-collapsed'); } catch (e) {}
    function toggle() {
        var c = document.documentElement.classList.toggle('pl-collapsed');
        try { localStorage.setItem(k, c ? '1' : '0'); } catch (e) {}
    }
    document.addEventListener('click', function (e) { if (e.target.closest('[data-pl-toggle]')) toggle(); });
    document.addEventListener('keydown', function (e) {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.closest && e.target.closest('[data-pl-toggle]')) { e.preventDefault(); toggle(); }
    });
})();

document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-shelf-dir]');
    if (!b) return;
    var track = b.closest('.shelf').querySelector('.shelf-track');
    track.scrollBy({ left: Number(b.dataset.shelfDir) * track.clientWidth * 0.8, behavior: 'smooth' });
});
</script>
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
                @if(false && isset($playlists) && ! $isAdminUser)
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
    <div class="center-col">
        @unless(request()->routeIs('login', 'register'))
            @hasSection('upnext')<div class="upnext-bar">@yield('upnext')</div>@endif
            <header class="topbar">
                <!-- <div class="topbar-start">
                    <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="app-sidebar" data-drawer-open>☰</button>
                    <a class="mobile-brand" href="{{ route('home') }}" aria-label="Awitify home">
                        <img class="brand-logo" src="{{ asset('images/awitify-icon.png') }}" alt="" width="30" height="30">
                        <span class="brand-name">awit<span>ify</span></span>
                    </a>
                    <div class="breadcrumbs"><a href="{{ route('home') }}">Library</a><span aria-hidden="true">/</span><strong>@yield('title', 'Song library')</strong></div>
                </div> -->
                <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="app-sidebar" data-drawer-open>☰</button>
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
    </div>
    @hasSection('rail')
        <aside class="rail-col" aria-label="Playlists, queue and lobby">@yield('rail')</aside>
    @endif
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
