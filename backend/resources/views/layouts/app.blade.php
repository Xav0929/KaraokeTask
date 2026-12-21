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
    <script>
(function () {
    var root = document.documentElement;
    var theme;
    try { theme = localStorage.getItem('theme'); } catch (e) {}
    if (theme !== 'light' && theme !== 'dark') {
        theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }
    root.setAttribute('data-theme', theme);
    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-theme-toggle]')) return;
        var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        root.setAttribute('data-theme', next);
        try { localStorage.setItem('theme', next); } catch (e) {}
    });
})();
</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
<style>
    /* ---------- theme toggle ---------- */
    .theme-toggle-top, .theme-toggle-float { flex: none; width: 46px; height: 46px; border-radius: 50%; border: 1px solid var(--border-default); background: var(--bg-surface); color: var(--text-primary); font-size: 18px; box-shadow: 0 6px 20px rgba(0,0,0,.22); transition: background .2s, border-color .2s, color .2s, transform .25s; }
    .theme-toggle-top span, .theme-toggle-float span { line-height: 1; }
    .theme-toggle-top:hover, .theme-toggle-float:hover { border-color: rgba(255,77,106,.6); background: var(--brand-soft); color: var(--brand-hover); transform: rotate(14deg); }
    .theme-toggle-float { position: fixed; right: 18px; bottom: 18px; z-index: 70; }
    .topbar-actions { flex-wrap: nowrap !important; }
    .topbar-actions .search-box { min-width: 0; }
    html[data-theme="light"] .theme-toggle-top, html[data-theme="light"] .theme-toggle-float { background: #fff; box-shadow: 0 6px 20px rgba(60,30,70,.14); }

    .profile-avatar { overflow: hidden; }
    .profile-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; border-radius: 50%; }

    .ic { width: 18px; height: 18px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; vertical-align: middle; }
    .theme-toggle .ic { width: 20px; height: 20px; }
    .acct-icon .ic { width: 20px; height: 20px; }
    .acct-avatar-edit .ic { width: 15px; height: 15px; }
    .acct-theme-btn .ic { width: 16px; height: 16px; vertical-align: -3px; margin-right: 4px; }

    /* ---------- full-screen video (songs without lyrics) ---------- */
    .gp--full .gp-video { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 76px !important; width: 100% !important; height: auto !important; transform: none !important; border-radius: 0 !important; border: 0 !important; box-shadow: none !important; background: #000; overflow: hidden; z-index: 50; }
    .gp--full .gp-video iframe { width: 100% !important; height: 100% !important; }
    .gp--full .gp-minimize, .gp--full .gp-credit { z-index: 8; }
    .gp--full .gp-credit { bottom: 90px; }

    .gp--full .gp-minimize { display: none !important; }
    .gp--full #gp-expand { transform: rotate(180deg); }

    .gp--full .gp-video { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 66px !important; width: auto !important; height: auto !important; background: #000 !important; overflow: hidden !important; }

    html:has(.gp--full), html:has(.gp--full) body { overflow: hidden !important; }
    .gp--full .gp-video { position: fixed !important; inset: 0 0 66px 0 !important; width: auto !important; height: auto !important; min-height: 0 !important; max-width: none !important; max-height: none !important; padding: 0 !important; margin: 0 !important; aspect-ratio: auto !important; transform: none !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; background: #000 !important; overflow: hidden !important; z-index: 50 !important; }
    .gp--full .gp-video > *, .gp--full #gp-yt { position: absolute !important; inset: 0 !important; width: 100% !important; height: 100% !important; max-width: none !important; max-height: none !important; margin: 0 !important; padding: 0 !important; transform: none !important; border: 0 !important; }

    /* ---------- player bar ---------- */
    .gp-bar .ic { width: 18px; height: 18px; }
    .gp-bar .ic-fill { fill: currentColor; stroke-width: 1.2; }
    html:not([data-theme="light"]) .gp-bar { background: rgba(14,12,20,.86); -webkit-backdrop-filter: blur(18px); backdrop-filter: blur(18px); border-top: 1px solid rgba(255,255,255,.08); box-shadow: 0 -12px 40px rgba(0,0,0,.45); }
    html[data-theme="light"] .gp-bar { background: rgba(255,255,255,.9); -webkit-backdrop-filter: blur(18px); backdrop-filter: blur(18px); border-top: 1px solid var(--border-subtle); box-shadow: 0 -12px 40px rgba(60,30,70,.12); }
    .gp-bar { padding: 10px 22px; }
    .gp-art { border-radius: 12px; box-shadow: 0 6px 18px rgba(220,10,45,.4); }
    .gp-art .ic { width: 20px; height: 20px; color: #fff; }
    .gp-text strong { font-weight: 700; }
    .gp-bar #gp-next-btn, .gp-bar #gp-full, .gp-bar #gp-expand, .gp-bar #gp-close { display: grid; place-items: center; width: 40px; height: 40px; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.08); color: var(--text-primary); transition: background .2s, border-color .2s, color .2s, transform .15s; }
    .gp-bar #gp-next-btn:hover, .gp-bar #gp-full:hover, .gp-bar #gp-expand:hover { background: rgba(255,77,106,.16); border-color: rgba(255,77,106,.5); color: #ff4d6a; transform: translateY(-1px); }
    .gp-bar #gp-close:hover { background: #dc0a2d; border-color: #dc0a2d; color: #fff; transform: translateY(-1px); }
    html[data-theme="light"] .gp-bar #gp-next-btn, html[data-theme="light"] .gp-bar #gp-full, html[data-theme="light"] .gp-bar #gp-expand, html[data-theme="light"] .gp-bar #gp-close { background: #f3eef7; border-color: var(--border-subtle); }
    .gp-bar #gp-play { display: grid; place-items: center; width: 44px; height: 44px; background: linear-gradient(135deg, #ff4d6a, #dc0a2d); border: 0; color: #fff; box-shadow: 0 8px 20px rgba(220,10,45,.45); transition: transform .15s, box-shadow .2s; }
    .gp-bar #gp-play .ic { width: 20px; height: 20px; }
    .gp-bar #gp-play:hover { background: linear-gradient(135deg, #ff6b84, #e8112f); color: #fff; transform: scale(1.07); box-shadow: 0 10px 26px rgba(220,10,45,.6); }
    .gp-bar #gp-play:active { transform: scale(.96); }
    .gp-progress { font-variant-numeric: tabular-nums; font-weight: 600; }
    .gp-bar input[type="range"] { -webkit-appearance: none; appearance: none; height: 18px; background: transparent; cursor: pointer; --p: 0%; }
    .gp-bar input[type="range"]::-webkit-slider-runnable-track { height: 5px; border-radius: 999px; background: linear-gradient(90deg, #ff4d6a, #dc0a2d) left center / var(--p) 100% no-repeat, rgba(255,255,255,.16); }
    .gp-bar input[type="range"]::-moz-range-track { height: 5px; border-radius: 999px; background: linear-gradient(90deg, #ff4d6a, #dc0a2d) left center / var(--p) 100% no-repeat, rgba(255,255,255,.16); }
    html[data-theme="light"] .gp-bar input[type="range"]::-webkit-slider-runnable-track { background: linear-gradient(90deg, #ff4d6a, #dc0a2d) left center / var(--p) 100% no-repeat, rgba(40,20,50,.14); }
    html[data-theme="light"] .gp-bar input[type="range"]::-moz-range-track { background: linear-gradient(90deg, #ff4d6a, #dc0a2d) left center / var(--p) 100% no-repeat, rgba(40,20,50,.14); }
    .gp-bar input[type="range"]::-webkit-slider-thumb { -webkit-appearance: none; width: 13px; height: 13px; margin-top: -4px; border: 0; border-radius: 50%; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.5); transform: scale(0); transition: transform .15s; }
    .gp-bar input[type="range"]::-moz-range-thumb { width: 13px; height: 13px; border: 0; border-radius: 50%; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.5); transform: scale(0); transition: transform .15s; }
    .gp-bar input[type="range"]:hover::-webkit-slider-thumb, .gp-bar input[type="range"]:active::-webkit-slider-thumb { transform: scale(1); }
    .gp-bar input[type="range"]:hover::-moz-range-thumb, .gp-bar input[type="range"]:active::-moz-range-thumb { transform: scale(1); }
    .gp--full #gp-expand { transform: rotate(180deg); }
    .gp--full #gp-expand:hover { transform: rotate(180deg) translateY(1px); }

    /* ---------- draggable mini video ---------- */
    .gp-drag { display: none; position: absolute; inset: 0; z-index: 3; cursor: grab; touch-action: none; }
    .gp--mini .gp-drag { display: block; }
    .gp-drag.is-drag { cursor: grabbing; }
    .gp--mini .gp-video { width: 220px; border: 1px solid rgba(255,255,255,.14); box-shadow: 0 14px 38px rgba(0,0,0,.55); }
    .gp--mini .gp-video::after { content: ""; position: absolute; top: 8px; left: 50%; width: 38px; height: 4px; border-radius: 4px; background: rgba(255,255,255,.6); transform: translateX(-50%); opacity: 0; transition: opacity .2s; z-index: 4; pointer-events: none; }
    .gp--mini .gp-video:hover::after { opacity: 1; }

    /* ---------- layout ---------- */
    .main-panel { display: flex; flex-direction: row; align-items: stretch; min-width: 0; }
    .center-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .content-grid { grid-template-columns: 1fr !important; }

    /* ---------- top bar + search ---------- */
    .topbar { justify-content: flex-start; padding-top: 22px !important; padding-bottom: 18px !important; background: transparent !important; }
    .upnext-bar + .topbar { padding-top: 10px !important; padding-bottom: 12px !important; }
    .topbar-actions { flex: 1; margin: 0; }
    .topbar-actions .search-box { width: 100%; max-width: none; height: 48px; border-radius: 999px !important; padding: 0 6px 0 18px; background: rgba(255,255,255,.05) !important; border: 1px solid rgba(255,255,255,.1) !important; box-shadow: 0 6px 20px rgba(0,0,0,.28); transition: border-color .2s, box-shadow .2s, background .2s; }
    .topbar-actions .search-box:hover { background: rgba(255,255,255,.07) !important; }
    .topbar-actions .search-box:focus-within { border-color: rgba(255,77,106,.65) !important; box-shadow: 0 0 0 4px rgba(255,77,106,.16), 0 6px 20px rgba(0,0,0,.28); background: rgba(255,255,255,.08) !important; }
    .topbar-actions .search-box input[type="search"] { background: transparent !important; border: 0 !important; outline: 0 !important; box-shadow: none !important; font-size: 15px; }
    .topbar-actions .search-box button { height: 36px; padding: 0 20px; border-radius: 999px !important; background: linear-gradient(135deg, #ff4d6a, #dc0a2d) !important; color: #fff !important; font-weight: 600; border: 0 !important; transition: filter .2s, transform .1s; }
    .topbar-actions .search-box button:hover { filter: brightness(1.12); }
    .topbar-actions .search-box button:active { transform: scale(.97); }

    /* ---------- right column (playlists + lobby) ---------- */
    .rail-col { width: 340px; flex: none; padding: 14px; gap: 10px; border-left: 1px solid rgba(255,255,255,.08); display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; overflow: hidden !important; align-self: flex-start; }
    .rail-col .right-rail { position: static; width: auto; max-width: none; height: 100%; min-height: 0; display: flex; flex-direction: column; gap: 10px; }
    .rail-col .right-rail > * { flex: none; padding: 16px 18px !important; }
    .rail-col .right-rail > .queue-card:has(.playlist-scroll) { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; }
    html body .rail-col .right-rail > .queue-card:has(.queue-scroll) { display: none !important; }
    .rail-col .queue-heading { padding: 2px 0; margin-bottom: 6px; }
    .rail-col .queue-empty { margin: 4px 0; font-size: 13px; }
    .rail-col .playlist-link { padding: 7px 10px; }
    .rail-col .playlist-scroll { max-height: none !important; flex: 1 1 auto; min-height: 84px; padding-right: 6px; margin-right: -4px; }
    .playlist-scroll { overflow-y: auto; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.25) transparent; }
    .playlist-scroll::-webkit-scrollbar { width: 5px; }
    .playlist-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.25); border-radius: 4px; }
    .pl-thumb { width: 28px; height: 28px; flex: none; border-radius: 6px; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; background: rgba(255,255,255,.08); }
    .pl-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }

    /* collapsible playlists */
    .pl-toggle { cursor: pointer; user-select: none; display: flex; align-items: center; gap: 8px; line-height: 1; }
    .pl-chev { width: 24px; height: 24px; flex: none; margin-left: 2px; border-radius: 50%; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12); display: inline-flex; align-items: center; justify-content: center; font-size: 0; color: #c9c9d1; transition: background .2s, color .2s, border-color .2s; }
    .pl-chev::before { content: ""; width: 6px; height: 6px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(45deg) translate(-1px, -1px); transition: transform .2s; }
    .pl-toggle:hover .pl-chev { background: rgba(255,77,106,.18); border-color: rgba(255,77,106,.5); color: #ff4d6a; }
    .pl-collapsed .pl-chev::before { transform: rotate(-45deg) translate(-1px, -1px); }
    .pl-collapsed .pl-chev { background: rgba(255,77,106,.14); color: #ff4d6a; }
    .pl-collapsed .playlist-scroll { display: none !important; }
    .pl-collapsed .rail-col .right-rail > .queue-card:has(.playlist-scroll) { flex: none !important; min-height: 0 !important; padding: 18px 18px !important; }

    @media (min-width: 1101px) {
        .rail-col .right-rail > .queue-card:has(.playlist-scroll) { flex: 1 1 0 !important; min-height: 120px !important; display: flex !important; flex-direction: column !important; overflow: hidden !important; }
        .rail-col .queue-heading { flex: none; }
        .rail-col .playlist-scroll { flex: 1 1 0 !important; min-height: 0 !important; overflow-y: auto !important; }
    }
    @media (max-width: 1100px) {
        .main-panel { flex-direction: column; }
        .rail-col { width: auto; height: auto; position: static; border-left: 0; padding: 0 20px 20px; overflow: visible !important; }
        .rail-col .right-rail { height: auto; }
        .rail-col .playlist-scroll { max-height: 156px !important; flex: none; }
    }

    /* ---------- up next bar ---------- */
    .upnext-bar { padding: 12px 40px 0 !important; }
    .upnext-bar .queue-card { display: flex; align-items: center !important; gap: 12px !important; padding: 8px 12px !important; border-radius: 14px !important; min-height: 0 !important; background: rgba(255,255,255,.05) !important; border: 1px solid rgba(255,255,255,.1) !important; box-shadow: 0 6px 20px rgba(0,0,0,.28) !important; }
    .upnext-bar .queue-heading { flex: none; display: flex; margin: 0 !important; padding: 0 12px 0 0 !important; border-right: 1px solid rgba(255,255,255,.1); }
    html body .upnext-bar .queue-card .queue-heading { flex-direction: row !important; align-items: center !important; justify-content: flex-start !important; gap: 12px !important; }
    .upnext-bar .queue-heading h2 { display: flex; align-items: center; gap: 8px; margin: 0 !important; font-size: 12px !important; font-weight: 700; line-height: 1; letter-spacing: .14em; text-transform: uppercase; white-space: nowrap; color: #b9b9c4; }
    .upnext-bar .queue-manage-link { font-size: 12px; font-weight: 600; line-height: 1; padding: 5px 12px !important; border-radius: 999px; border: 1px solid rgba(255,77,106,.4); background: rgba(255,77,106,.1); color: #ff4d6a; cursor: pointer; transition: background .2s, color .2s; }
    .upnext-bar .queue-manage-link:hover { background: #ff4d6a; color: #fff; }

    .upnext-bar .queue-scroll { order: 2; flex: 1; min-width: 0; display: flex; counter-reset: up; gap: 8px !important; align-items: center !important; padding: 0 !important; margin: 0 !important; max-height: none !important; overflow-x: auto; overflow-y: hidden !important; scrollbar-width: none !important; scroll-behavior: smooth; }
    .upnext-bar .queue-scroll::-webkit-scrollbar { display: none; }
    .upnext-bar .queue-item { counter-increment: up; flex: none; display: flex; align-items: center !important; gap: 8px !important; width: 200px !important; height: 44px; margin: 0; padding: 0 8px !important; box-sizing: border-box; border-radius: 12px !important; background: rgba(255,255,255,.05) !important; border: 1px solid rgba(255,255,255,.08) !important; transition: transform .15s, background .15s; }
    .upnext-bar .queue-item::before { content: counter(up); flex: none; display: flex; align-items: center; justify-content: center; width: 26px !important; height: 26px !important; border-radius: 7px !important; background: rgba(255,255,255,.08); color: #d4d4dc; font-size: 12px !important; font-weight: 700; }
    .upnext-bar .queue-item:first-child { border-color: rgba(255,77,106,.45) !important; background: rgba(255,77,106,.1) !important; }
    .upnext-bar .queue-item:first-child::before { background: linear-gradient(135deg, #ff4d6a, #dc0a2d); color: #fff; }
    .upnext-bar .queue-item:hover { transform: translateY(-1px); background: rgba(255,255,255,.09) !important; }
    .upnext-bar .queue-item-copy { flex: 1; min-width: 0; }
    .upnext-bar .queue-item-copy strong, .upnext-bar .queue-item-copy span { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .upnext-bar .queue-item-copy strong { font-size: 12.5px !important; font-weight: 600; line-height: 1.25; }
    .upnext-bar .queue-item-copy span { font-size: 11px !important; line-height: 1.2; color: #9a9aa6; }
    .upnext-bar .queue-remove { flex: none; opacity: .45; transition: opacity .15s; }
    .upnext-bar .queue-item:hover .queue-remove { opacity: 1; }
    .upnext-bar .queue-empty { margin: 0; font-size: 13px; line-height: 44px; color: #9a9aa6; }

    .upnext-bar .up-arrow { display: inline-flex; align-items: center; justify-content: center; flex: none; width: 30px; height: 30px; border-radius: 50%; border: 1px solid rgba(255,255,255,.12); background: rgba(255,255,255,.06); color: #fff; font-size: 18px; line-height: 1; cursor: pointer; transition: background .2s, border-color .2s; }
    .upnext-bar .up-arrow:hover { background: rgba(255,77,106,.28); border-color: rgba(255,77,106,.5); }
    .upnext-bar .up-arrow:active { transform: scale(.94); }
    .upnext-bar .up-arrow-prev { order: 1; }
    .upnext-bar .up-arrow-next { order: 3; }

    @media (max-width: 820px) {
        html body .app-page .center-col { min-width: 0; max-width: 100%; overflow-x: clip; }
        html body .upnext-bar { padding: 12px 14px 0 !important; width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box; }
        html body .upnext-bar .queue-card { display: grid !important; grid-template-columns: minmax(0, 1fr) auto auto; grid-template-areas: "head prev next" "list list list"; gap: 10px 8px !important; align-items: center !important; width: 100%; max-width: 100%; box-sizing: border-box; padding: 10px 12px !important; overflow: hidden; }
        html body .upnext-bar .queue-heading { grid-area: head; min-width: 0; flex-wrap: nowrap !important; border-right: 0 !important; padding: 0 !important; }
        html body .upnext-bar .up-arrow-prev { grid-area: prev; order: 0; }
        html body .upnext-bar .up-arrow-next { grid-area: next; order: 0; }
        html body .upnext-bar .up-arrow { width: 28px; height: 28px; font-size: 16px; }
        html body .upnext-bar .queue-scroll { grid-area: list; order: 0; width: 100%; min-width: 0; max-width: 100%; }
        html body .upnext-bar .queue-item { width: 190px !important; }
        html body .upnext-bar + .topbar { padding: 10px 14px 0 !important; }
    }

    /* ---------- "Jump back in" cards ---------- */
    .shelf { margin: 12px 0 2px; }
    #playlist-edit-modal { width: min(480px, 94vw); padding: 0; overflow: hidden !important; border-radius: 20px !important; border: 1px solid rgba(255,255,255,.12) !important; background: linear-gradient(160deg, rgba(42,38,50,.98), rgba(22,20,28,.98)) !important; box-shadow: 0 30px 80px rgba(0,0,0,.6); }
    #playlist-edit-modal::backdrop { background: rgba(0,0,0,.6); backdrop-filter: blur(4px); }
    #playlist-edit-modal[open], .album-modal[open] { display: flex !important; flex-direction: column; max-height: 90vh !important; max-height: 90dvh !important; }
    #playlist-edit-modal .queue-modal-body, .album-modal .queue-modal-body { flex: 1 1 auto; min-height: 0; max-height: none !important; overflow-y: auto !important; padding: 22px 24px 28px; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.25) transparent; }
    #playlist-edit-modal .playlist-edit-form { padding-bottom: 6px; }
    @media (max-height: 700px) {
        #playlist-edit-modal .pl-edit-head { padding: 8px 12px; }
        #playlist-edit-modal .pl-edit-cover { width: 48px; height: 48px; font-size: 20px; }
        .playlist-edit-form textarea { min-height: 60px; }
    }
    #playlist-edit-modal .queue-modal-head h2 { font-size: 20px; margin: 0; }
    .playlist-edit-form { display: flex; flex-direction: column; gap: 14px; }
    .pl-edit-head { display: flex; align-items: center; gap: 14px; padding: 12px 14px; border-radius: 14px; background: rgba(255,255,255,.04); border: 1px solid rgba(255,255,255,.08); }
    .pl-edit-cover { flex: none; width: 64px; height: 64px; border-radius: 12px; overflow: hidden; display: flex; align-items: center; justify-content: center; font-size: 26px; color: #fff; background: linear-gradient(135deg, #ff4d6a, #dc0a2d); box-shadow: 0 8px 20px rgba(0,0,0,.4); }
    .pl-edit-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .pl-edit-head strong { display: block; font-size: 15px; }
    .pl-edit-head small { color: #9a9aa6; font-size: 12px; }
    .playlist-edit-form label { display: flex; flex-direction: column; gap: 6px; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9a9aa6; }
    .playlist-edit-form input:not([type="file"]):not([type="checkbox"]), .playlist-edit-form textarea { width: 100%; box-sizing: border-box; padding: 11px 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,.12); background: rgba(255,255,255,.05); color: #fff; font: inherit; font-size: 14px; letter-spacing: 0; text-transform: none; transition: border-color .2s, box-shadow .2s, background .2s; }
    .playlist-edit-form textarea { resize: vertical; min-height: 84px; }
    .playlist-edit-form input:not([type="file"]):not([type="checkbox"]):focus, .playlist-edit-form textarea:focus { outline: 0; border-color: rgba(255,77,106,.65); box-shadow: 0 0 0 4px rgba(255,77,106,.16); background: rgba(255,255,255,.08); }
    .playlist-edit-form input[type="file"] { padding: 12px; border: 1.5px dashed rgba(255,255,255,.28); border-radius: 12px; background: rgba(255,255,255,.03); color: #9a9aa6; font-size: 13px; letter-spacing: 0; text-transform: none; cursor: pointer; transition: border-color .2s, background .2s; }
    .playlist-edit-form input[type="file"]:hover { border-color: rgba(255,77,106,.6); background: rgba(255,77,106,.06); }
    .playlist-edit-form input[type="file"]::file-selector-button { margin-right: 12px; padding: 7px 16px; border: 0; border-radius: 999px; background: linear-gradient(135deg, #ff4d6a, #dc0a2d); color: #fff; font-weight: 600; font-size: 12px; cursor: pointer; }
    .playlist-edit-form label.check { flex-direction: row; align-items: center; gap: 10px; font-size: 13px; font-weight: 400; letter-spacing: 0; text-transform: none; color: #c9c9d1; cursor: pointer; }
    .playlist-edit-form label.check input { width: 16px; height: 16px; accent-color: #dc0a2d; }
    .playlist-edit-form .button { height: 46px; margin-top: 4px; border-radius: 999px; font-weight: 700; background: linear-gradient(135deg, #ff4d6a, #dc0a2d); box-shadow: 0 8px 20px rgba(220,10,45,.35); }
    .playlist-edit-form .button:hover { filter: brightness(1.1); }
    .album-modal { overflow: hidden !important; max-height: 90vh; }
    .album-modal .queue-modal-body { max-height: 90vh !important; overflow-y: auto !important; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.25) transparent; }
    .album-preview img[hidden], [data-preview-img][hidden] { display: none !important; }
    .cover-drop { position: relative; display: flex; align-items: center; gap: 14px; margin-top: 8px; padding: 14px 16px; border: 1.5px dashed rgba(255,255,255,.28); border-radius: 12px; background: rgba(255,255,255,.03); cursor: pointer; transition: border-color .2s, background .2s; }
    .cover-drop:hover { border-color: rgba(255,77,106,.6); background: rgba(255,77,106,.06); }
    .cover-drop.is-over { border-color: #ff4d6a; background: rgba(255,77,106,.14); }
    .cover-drop.has-image { border-style: solid; border-color: rgba(255,77,106,.45); }
    .cover-drop-icon { flex: none; width: 40px; height: 40px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; background: rgba(255,255,255,.08); color: #ff4d6a; }
    .cover-drop-copy { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; font-size: 14px; font-weight: 600; }
    .cover-drop-copy small { font-size: 12px; font-weight: 400; color: #9a9aa6; }
    .cover-remove { flex: none; padding: 5px 12px; border-radius: 999px; border: 1px solid rgba(255,255,255,.2); background: transparent; color: #fff; font-size: 12px; cursor: pointer; }
    .cover-remove:hover { background: #dc0a2d; border-color: #dc0a2d; }
    .shelf-add { scroll-snap-align: start; }
    .shelf-nav { align-items: center; }
    .shelf-nav .shelf-add-head { width: auto; height: 26px; padding: 0 12px; margin-right: 6px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1; white-space: nowrap; border: 1px solid rgba(255,77,106,.45); background: rgba(255,77,106,.12); color: #ff4d6a; }
    .shelf-nav .shelf-add-head:hover { background: #ff4d6a; color: #fff; }
    .shelf .shelf-art img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
    .shelf-card { position: relative; }
    .album-tools { position: absolute; top: 12px; right: 12px; display: flex; gap: 4px; z-index: 2; }
    .album-tool { width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; background: rgba(0,0,0,.62); color: #fff; border: 1px solid rgba(255,255,255,.25); cursor: pointer; }
    .album-tool:hover { background: #dc0a2d; border-color: #dc0a2d; }
    .album-draft { position: absolute; left: 12px; top: 12px; z-index: 2; padding: 2px 8px; border-radius: 999px; background: rgba(0,0,0,.68); color: #ffd27a; font-size: 10px; font-weight: 700; letter-spacing: .04em; }
    .shelf-add { flex: 0 0 128px; width: 128px; align-self: stretch; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; padding: 8px; border-radius: 12px; border: 1.5px dashed rgba(255,255,255,.25); background: transparent; color: #c9c9d1; font: inherit; cursor: pointer; transition: background .2s, border-color .2s, color .2s; }
    .shelf-add:hover { background: rgba(255,77,106,.1); border-color: rgba(255,77,106,.6); color: #fff; }
    .shelf-add-plus { font-size: 30px; line-height: 1; }
    .album-modal { width: min(560px, 94vw); }
    .album-modal .stack-form { display: flex; flex-direction: column; gap: 10px; }
    .album-preview { width: 128px; padding: 8px; border-radius: 12px; background: rgba(255,255,255,.04); margin-bottom: 4px; }
    .album-preview .shelf-art { position: relative; aspect-ratio: 1; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 30px; color: #fff; margin-bottom: 8px; overflow: hidden; }
    .album-preview .shelf-art img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .album-preview strong { display: block; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .album-songs { max-height: 200px; overflow-y: auto; margin-top: 6px; padding-right: 6px; }
    .shelf-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
    .shelf-head h2 { font-size: 17px; margin: 0; }
    .shelf-nav { display: flex; gap: 6px; }
    .shelf-nav button { width: 26px; height: 26px; border-radius: 50%; border: 1px solid rgba(255,255,255,.12); background: rgba(255,255,255,.06); color: #fff; font-size: 16px; line-height: 1; cursor: pointer; transition: background .2s; }
    .shelf-nav button:hover { background: rgba(255,77,106,.25); }
    .shelf-track { display: flex; align-items: flex-start; gap: 10px; overflow-x: auto; scroll-snap-type: x proximity; padding: 2px 2px 8px; scrollbar-width: none; }
    .shelf-track::-webkit-scrollbar { display: none; }
    .shelf-card { flex: 0 0 128px; width: 128px; min-width: 128px; max-width: 128px; box-sizing: border-box; overflow: hidden; scroll-snap-align: start; display: block; padding: 8px; border-radius: 12px; background: rgba(255,255,255,.04); color: inherit; text-decoration: none; transition: background .2s, transform .2s; }
    .shelf-card:hover { background: rgba(255,255,255,.09); transform: translateY(-2px); }
    .shelf-art { position: relative; width: 100%; aspect-ratio: 1 / 1; height: auto; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 30px; color: #fff; margin-bottom: 8px; overflow: hidden; box-shadow: 0 8px 20px rgba(0,0,0,.35); }
    .shelf-art img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .shelf-card strong { display: block; font-size: 13px; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .shelf-sub { display: block; margin-top: 2px; font-size: 11.5px; color: #9a9aa6; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    /* ===== Light mode: login / register ===== */
    html[data-theme="light"] .auth-stage-title, html[data-theme="light"] .auth-stage-copy { color: #fff; text-shadow: 0 2px 12px rgba(0,0,0,.55); }
    html[data-theme="light"] .auth-stage-copy { color: rgba(255,255,255,.85); }
    html[data-theme="light"] .auth-stage .brand-name { color: #fff; }
    html[data-theme="light"] .auth-panel { background: radial-gradient(700px 420px at 100% 0%, rgba(255,143,163,.18), transparent 60%), radial-gradient(600px 380px at 0% 100%, rgba(167,139,250,.14), transparent 60%), linear-gradient(180deg, #fff, #faf6fb); }
    html[data-theme="light"] .auth-form-wrap h1 { color: #1d1921; letter-spacing: -.02em; }
    html[data-theme="light"] .auth-form-intro { color: var(--text-secondary); }
    html[data-theme="light"] .auth-form-wrap .form-input,
    html[data-theme="light"] .auth-form .form-input { background: #fff; border: 1px solid var(--border-default); border-radius: 12px; color: #1d1921; box-shadow: 0 1px 2px rgba(40,20,50,.05); transition: border-color .2s, box-shadow .2s; }
    html[data-theme="light"] .auth-form-wrap .form-input:focus,
    html[data-theme="light"] .auth-form .form-input:focus { border-color: rgba(198,40,61,.65); box-shadow: 0 0 0 4px rgba(198,40,61,.13); outline: none; }
    html[data-theme="light"] .auth-form input:-webkit-autofill,
    html[data-theme="light"] .auth-form input:-webkit-autofill:hover,
    html[data-theme="light"] .auth-form input:-webkit-autofill:focus { -webkit-box-shadow: 0 0 0 1000px #fff inset !important; -webkit-text-fill-color: #1d1921 !important; caret-color: #1d1921; border: 1px solid var(--border-default); }
    html[data-theme="light"] .auth-submit { background: linear-gradient(135deg, #ff4d6a, #dc0a2d); color: #fff; border-radius: 12px; box-shadow: 0 10px 24px rgba(220,10,45,.3); transition: transform .15s, box-shadow .2s; }
    html[data-theme="light"] .auth-submit:hover { transform: translateY(-1px); box-shadow: 0 14px 30px rgba(220,10,45,.38); }
    html[data-theme="light"] .auth-footer { border-top-color: var(--border-subtle); color: var(--text-muted); }
    html[data-theme="light"] .auth-footer a { color: #c6283d; font-weight: 700; }
    html[data-theme="light"] .auth-back-link { color: var(--text-secondary); }
    html[data-theme="light"] .auth-back-link:hover { color: #c6283d; }
    html[data-theme="light"] .auth-message-error { background: #fff1f3; border: 1px solid rgba(198,40,61,.35); color: #b3203a; border-radius: 12px; }
    html[data-theme="light"] .theme-toggle-float { right: 24px; bottom: 24px; }

    html[data-theme="light"] .auth-panel { background: #fff; }

    /* ===== Light mode polish ===== */
    html[data-theme="light"] body,
    html[data-theme="light"] .app-shell,
    html[data-theme="light"] .main-panel,
    html[data-theme="light"] .center-col { background: transparent; }
    html[data-theme="light"] body { background: radial-gradient(900px 500px at 12% -8%, rgba(255,143,163,.22), transparent 60%), radial-gradient(800px 480px at 95% 8%, rgba(167,139,250,.16), transparent 60%), linear-gradient(180deg, #faf6fb, #f3eef7) fixed; }
    html[data-theme="light"] ::selection { background: rgba(220,10,45,.2); }

    /* sidebar */
    html[data-theme="light"] .sidebar { background: #fff; border-right: 1px solid var(--border-subtle); box-shadow: 4px 0 24px rgba(60,30,70,.05); }
    html[data-theme="light"] .nav-item { border-radius: 12px; transition: background .2s, color .2s; }
    html[data-theme="light"] .nav-item:hover { background: #f6f0f8; color: var(--text-primary); }
    html[data-theme="light"] .nav-item.nav-active { background: linear-gradient(135deg, #fde8ec, #fff1f4); color: #c6283d; font-weight: 700; box-shadow: inset 3px 0 0 #d8334a, 0 4px 12px rgba(198,40,61,.1); }
    html[data-theme="light"] .profile-row { border-top-color: var(--border-subtle); }
    html[data-theme="light"] .profile-avatar { box-shadow: 0 4px 12px rgba(198,40,61,.3); }
    html[data-theme="light"] .theme-toggle { border-radius: 50%; }
    html[data-theme="light"] .theme-toggle:hover { background: #fde8ec; color: #c6283d; }

    /* page headings, chips, footer */
    html[data-theme="light"] h1 { color: #1d1921; letter-spacing: -.02em; }
    html[data-theme="light"] .result-count { color: var(--text-muted); }
    html[data-theme="light"] .category-chip { background: #fff; border: 1px solid var(--border-default); color: var(--text-secondary); box-shadow: 0 1px 2px rgba(40,20,50,.05); transition: border-color .2s, color .2s, transform .15s, box-shadow .2s; }
    html[data-theme="light"] .category-chip:hover { border-color: #d8334a; color: #c6283d; transform: translateY(-1px); }
    html[data-theme="light"] .category-chip.category-selected { background: linear-gradient(135deg, #ff4d6a, #dc0a2d); border-color: transparent; color: #fff; box-shadow: 0 6px 16px rgba(220,10,45,.28); }
    html[data-theme="light"] .site-footer { border-top-color: var(--border-subtle); color: var(--text-muted); }

    /* search bar */
    html[data-theme="light"] .topbar-actions .search-box { box-shadow: 0 8px 24px rgba(60,30,70,.09); }
    html[data-theme="light"] .topbar-actions .search-box:focus-within { border-color: rgba(198,40,61,.6) !important; box-shadow: 0 0 0 4px rgba(198,40,61,.14), 0 8px 24px rgba(60,30,70,.1) !important; }

    /* song rows */
    html[data-theme="light"] .song-row { background: #fff; border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 1px 2px rgba(40,20,50,.04); transition: box-shadow .2s, transform .15s, border-color .2s; }
    html[data-theme="light"] .song-row:hover { border-color: rgba(198,40,61,.3); box-shadow: 0 10px 26px rgba(60,30,70,.1); transform: translateY(-1px); }
    html[data-theme="light"] .table-heading { color: var(--text-muted); }
    html[data-theme="light"] .song-title-cell span, html[data-theme="light"] .song-mood, html[data-theme="light"] .song-length { color: var(--text-secondary); }
    html[data-theme="light"] .icon-button { color: var(--text-secondary); border-radius: 50%; }
    html[data-theme="light"] .icon-button:hover { background: #fde8ec; color: #c6283d; }
    html[data-theme="light"] .favorite-button.is-favorite { color: #e0245e; }

    /* collection cards */
    html[data-theme="light"] .shelf-head h2 { color: var(--text-primary); }
    html[data-theme="light"] .shelf-card { border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 2px 8px rgba(60,30,70,.06); }
    html[data-theme="light"] .shelf-card:hover { background: #fff; border-color: rgba(198,40,61,.3); box-shadow: 0 14px 30px rgba(60,30,70,.14); transform: translateY(-3px); }
    html[data-theme="light"] .shelf-art { box-shadow: 0 8px 18px rgba(60,30,70,.2); }

    /* right column */
    html[data-theme="light"] .rail-col { background: rgba(255,255,255,.55); backdrop-filter: blur(10px); border-left: 1px solid var(--border-subtle); }
    html[data-theme="light"] .queue-card { background: #fff; border: 1px solid var(--border-subtle); border-radius: 16px; box-shadow: 0 8px 24px rgba(60,30,70,.07); }
    html[data-theme="light"] .playlist-link { border-radius: 10px; color: var(--text-primary); }
    html[data-theme="light"] .playlist-link:hover { background: #fdf1f4; }
    html[data-theme="light"] .playlist-link.nav-active { background: #fde8ec; color: #c6283d; }
    html[data-theme="light"] .lobby-box { box-shadow: 0 10px 28px rgba(198,40,61,.12); }

    /* up next bar */
    html[data-theme="light"] .upnext-bar .queue-card { background: #fff !important; border: 1px solid var(--border-subtle) !important; box-shadow: 0 10px 30px rgba(60,30,70,.09) !important; }
    html[data-theme="light"] .upnext-bar .queue-heading { border-right-color: var(--border-subtle); }
    html[data-theme="light"] .upnext-bar .queue-heading h2 { color: var(--text-muted); }
    html[data-theme="light"] .upnext-bar .queue-item { background: #faf7fb !important; border-color: var(--border-subtle) !important; }
    html[data-theme="light"] .upnext-bar .queue-item:hover { background: #fff !important; box-shadow: 0 6px 16px rgba(60,30,70,.1); }
    html[data-theme="light"] .upnext-bar .queue-item:first-child { background: linear-gradient(135deg, #fff1f4, #fde8ec) !important; border-color: rgba(198,40,61,.4) !important; }
    html[data-theme="light"] .upnext-bar .queue-item::before { background: #ece5f0; color: var(--text-secondary); }
    html[data-theme="light"] .upnext-bar .queue-item:first-child::before { background: linear-gradient(135deg, #ff4d6a, #dc0a2d); color: #fff; }
    html[data-theme="light"] .upnext-bar .queue-item-copy span, html[data-theme="light"] .upnext-bar .queue-empty { color: var(--text-muted); }
    html[data-theme="light"] .upnext-bar .up-arrow { background: #fff; border-color: var(--border-default); color: var(--text-primary); }
    html[data-theme="light"] .upnext-bar .up-arrow:hover { background: #fde8ec; border-color: rgba(198,40,61,.5); color: #c6283d; }

    /* buttons */
    html[data-theme="light"] .button:not(.button-outline) { background: linear-gradient(135deg, #ff4d6a, #dc0a2d); color: #fff; box-shadow: 0 6px 16px rgba(220,10,45,.28); }
    html[data-theme="light"] .button-outline { background: #fff; color: var(--text-primary); border-color: var(--border-default); }
    html[data-theme="light"] .button-outline:hover { border-color: #d8334a; color: #c6283d; }

    /* windows */
    html[data-theme="light"] .queue-modal { border-radius: 20px; box-shadow: 0 30px 80px rgba(40,20,50,.25); }
    html[data-theme="light"] .queue-modal::backdrop { background: rgba(40,25,50,.35); backdrop-filter: blur(4px); }
    html[data-theme="light"] #playlist-edit-modal { background: #fff !important; border-color: var(--border-default) !important; }
    html[data-theme="light"] .pl-edit-head, html[data-theme="light"] .album-preview { background: var(--bg-surface-alt); border-color: var(--border-subtle); }
    html[data-theme="light"] .cover-drop, html[data-theme="light"] .playlist-edit-form input[type="file"] { background: var(--bg-surface-alt); border-color: var(--border-strong); color: var(--text-secondary); }
    html[data-theme="light"] .cover-drop-copy small { color: var(--text-muted); }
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
document.addEventListener('click', function (e) {
    var u = e.target.closest('[data-up-dir]');
    if (!u) return;
    var sc = u.closest('.queue-card').querySelector('.queue-scroll');
    sc.scrollBy({ left: Number(u.dataset.upDir) * sc.clientWidth * 0.8, behavior: 'smooth' });
});
</script>
<script>
document.addEventListener('input', function (e) {
    var f = e.target.closest('[data-album-form]');
    if (!f) return;
    var name = f.querySelector('[name="name"]').value.trim();
    f.querySelector('[data-preview-name]').textContent = name || 'New album';
    var url = f.querySelector('[name="cover_url"]').value.trim();
    var img = f.querySelector('[data-preview-img]');
    if (/^(https:\/\/|data:image\/)/i.test(url)) { img.src = url; img.hidden = false; } else { img.hidden = true; }
    var n = f.querySelectorAll('input[name="song_ids[]"]:checked').length;
    f.querySelector('[data-preview-sub]').textContent = n + (n === 1 ? ' song' : ' songs');
});
</script>
<script>
(function () {
    var SIZE = 320;
    function zoneOf(e) { return e.target && e.target.closest ? e.target.closest('[data-cover-drop]') : null; }
    function setCover(zone, dataUrl, label) {
        var form = zone.closest('[data-album-form]');
        zone.querySelector('[data-cover-value]').value = dataUrl;
        var img = form && form.querySelector('[data-preview-img]');
        if (img) { if (dataUrl) { img.src = dataUrl; img.hidden = false; } else { img.hidden = true; img.removeAttribute('src'); } }
        zone.querySelector('[data-cover-remove]').hidden = !dataUrl;
        zone.querySelector('[data-cover-text]').textContent = label;
        zone.classList.toggle('has-image', !!dataUrl);
    }
    function handle(zone, file) {
        if (!zone || !file) return;
        var text = zone.querySelector('[data-cover-text]');
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { text.textContent = 'Please use a JPG, PNG or WEBP image.'; return; }
        var reader = new FileReader();
        reader.onload = function () {
            var im = new Image();
            im.onload = function () {
                var side = Math.min(im.width, im.height);
                var size = Math.min(SIZE, side);
                var c = document.createElement('canvas');
                c.width = size; c.height = size;
                var ctx = c.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);
                ctx.drawImage(im, (im.width - side) / 2, (im.height - side) / 2, side, side, 0, 0, size, size);
                setCover(zone, c.toDataURL('image/jpeg', 0.78), '✓ ' + file.name);
            };
            im.onerror = function () { text.textContent = 'That file could not be read as an image.'; };
            im.src = reader.result;
        };
        reader.readAsDataURL(file);
    }
    document.addEventListener('dragover', function (e) { var z = zoneOf(e); if (z) { e.preventDefault(); z.classList.add('is-over'); } });
    document.addEventListener('dragleave', function (e) { var z = zoneOf(e); if (z) z.classList.remove('is-over'); });
    document.addEventListener('drop', function (e) {
        var z = zoneOf(e);
        if (!z) return;
        e.preventDefault();
        z.classList.remove('is-over');
        handle(z, e.dataTransfer && e.dataTransfer.files[0]);
    });
    document.addEventListener('click', function (e) {
        if (e.target.matches && e.target.matches('[data-cover-file]')) return;
        var rm = e.target.closest ? e.target.closest('[data-cover-remove]') : null;
        if (rm) { e.preventDefault(); e.stopPropagation(); setCover(rm.closest('[data-cover-drop]'), '', 'Drag & drop an image here'); return; }
        var z = zoneOf(e);
        if (z) z.querySelector('[data-cover-file]').click();
    });
    document.addEventListener('change', function (e) {
        if (e.target.matches && e.target.matches('[data-cover-file]')) {
            handle(e.target.closest('[data-cover-drop]'), e.target.files[0]);
            e.target.value = '';
        }
    });
})();
</script>
<script>
document.addEventListener('change', function (e) {
    var i = e.target;
    if (!i.matches || !i.matches('#playlist-edit-modal input[type="file"]')) return;
    var f = i.files[0];
    if (!f || !/^image\//.test(f.type)) return;
    var box = i.closest('dialog').querySelector('.pl-edit-cover');
    var r = new FileReader();
    r.onload = function () { box.innerHTML = '<img alt="">'; box.firstChild.src = r.result; };
    r.readAsDataURL(f);
});
</script>
<style>
    .tt { position: fixed; z-index: 9999; max-width: 240px; padding: 6px 10px; border-radius: 8px; background: #0c0a10; color: #fff; border: 1px solid rgba(255,255,255,.14); box-shadow: 0 8px 24px rgba(0,0,0,.45); font-size: 12px; font-weight: 600; line-height: 1.3; pointer-events: none; opacity: 0; transform: translateY(4px); transition: opacity .15s, transform .15s; }
    .tt.on { opacity: 1; transform: none; }
    .tt.below { transform: translateY(-4px); }
    .tt.below.on { transform: none; }
</style>
<script>
(function () {
    var tip, timer, cur;
    var SEL = 'button, a, summary, input[type="range"], [data-tip], .gp-drag';
    function label(el) {
        return (el.getAttribute('data-tip') || el.getAttribute('data-title') || el.getAttribute('title') || el.getAttribute('aria-label') || '').trim();
    }
    function iconOnly(el) {
        return el.hasAttribute('data-tip') || el.textContent.replace(/\s+/g, '').length <= 2;
    }
    function hide() {
        clearTimeout(timer);
        if (tip) tip.classList.remove('on');
        cur = null;
    }
    function show(el) {
        var text = label(el);
        if (!text) return;
        if (el.hasAttribute('title')) { el.setAttribute('data-title', el.getAttribute('title')); el.removeAttribute('title'); }
        if (!tip) {
            tip = document.createElement('div');
            tip.className = 'tt';
            tip.setAttribute('role', 'tooltip');
            document.body.appendChild(tip);
        }
        tip.textContent = text;
        var r = el.getBoundingClientRect(), w = tip.offsetWidth, h = tip.offsetHeight;
        var x = Math.max(8, Math.min(r.left + r.width / 2 - w / 2, document.documentElement.clientWidth - w - 8));
        var y = r.top - h - 10, below = y < 8;
        if (below) y = r.bottom + 10;
        tip.style.left = x + 'px';
        tip.style.top = y + 'px';
        tip.classList.toggle('below', below);
        tip.classList.add('on');
    }
    document.addEventListener('pointerover', function (e) {
        if (e.pointerType === 'touch') return;
        var el = e.target.closest ? e.target.closest(SEL) : null;
        if (el === cur) return;
        hide();
        if (!el || !iconOnly(el)) return;
        cur = el;
        timer = setTimeout(function () { show(el); }, 350);
    });
    document.addEventListener('focusin', function (e) {
        var el = e.target.closest ? e.target.closest(SEL) : null;
        if (el && iconOnly(el) && el.matches(':focus-visible')) { hide(); cur = el; show(el); }
    });
    document.addEventListener('focusout', hide);
    document.addEventListener('pointerdown', hide, true);
    document.addEventListener('scroll', hide, true);
    document.documentElement.addEventListener('mouseleave', hide);
})();
</script>
</head>
<body class="{{ request()->routeIs('login', 'register', 'two-factor.challenge') ? 'auth-page' : 'app-page' }}">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2m-7.07-17.07 1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/></symbol>
<symbol id="i-moon" viewBox="0 0 24 24"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></symbol>
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></symbol>
<symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></symbol>
<symbol id="i-dash" viewBox="0 0 24 24"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></symbol>
<symbol id="i-compass" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></symbol>
<symbol id="i-trend" viewBox="0 0 24 24"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></symbol>
<symbol id="i-sparkles" viewBox="0 0 24 24"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></symbol>
<symbol id="i-sliders" viewBox="0 0 24 24"><line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
<symbol id="i-key" viewBox="0 0 24 24"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"/><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/></symbol>
<symbol id="i-shield" viewBox="0 0 24 24"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></symbol>
<symbol id="i-pencil" viewBox="0 0 24 24"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></symbol>
<symbol id="i-camera" viewBox="0 0 24 24"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></symbol>
<symbol id="i-play" viewBox="0 0 24 24"><polygon points="7 4 20 12 7 20 7 4"/></symbol>
<symbol id="i-pause" viewBox="0 0 24 24"><rect x="14" y="4" width="4" height="16" rx="1"/><rect x="6" y="4" width="4" height="16" rx="1"/></symbol>
<symbol id="i-skip" viewBox="0 0 24 24"><polygon points="5 4 15 12 5 20 5 4"/><line x1="19" x2="19" y1="5" y2="19"/></symbol>
<symbol id="i-maximize" viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></symbol>
<symbol id="i-chevup" viewBox="0 0 24 24"><path d="m18 15-6-6-6 6"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></symbol>
<symbol id="i-music" viewBox="0 0 24 24"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></symbol>
</defs></svg>
<div class="app-shell">
    @unless(request()->routeIs('login', 'register', 'two-factor.challenge'))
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
                    <a class="nav-item {{ request()->routeIs('admin.dashboard') ? 'nav-active' : '' }}" href="{{ route('admin.dashboard') }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-dash"/></svg></span><span>Admin dashboard</span></a>
                @endif
                <a class="nav-item {{ request()->routeIs('home') && request('view', 'discover') === 'discover' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'discover']) }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-compass"/></svg></span><span>Discover</span></a>
                @unless($isAdminUser)<a class="nav-item {{ request('view') === 'popular' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'popular']) }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-trend"/></svg></span><span>Popular</span></a>
                <a class="nav-item {{ request('view') === 'recently-added' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'recently-added']) }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-sparkles"/></svg></span><span>Recently added</span></a>@endunless
                @auth

                    @unless($isAdminUser)<a class="nav-item {{ request('view') === 'favorites' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'favorites']) }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-heart"/></svg></span><span>Favorites</span></a>
                    <a class="nav-item {{ request('view') === 'recent' ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'recent']) }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-clock"/></svg></span><span>Recently played</span></a>@endunless
                    @if($isAdminUser)
                        <a class="nav-item {{ request()->routeIs('admin.index') ? 'nav-active' : '' }}" href="{{ route('admin.index') }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-sliders"/></svg></span><span>Library control</span></a>
                    
                    @endif
                    <a class="nav-item {{ request()->routeIs('account') ? 'nav-active' : '' }}" href="{{ route('account') }}"><span class="nav-symbol" aria-hidden="true"><svg class="ic"><use href="#i-user"/></svg></span><span>Account settings</span></a>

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
                    <div class="profile-avatar" aria-hidden="true">@if(auth()->user()->avatar_url)<img src="{{ auth()->user()->avatar_url }}" alt="">@else{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}@endif</div>
                    <div class="profile-copy">
                        <a href="{{ route('account') }}"><strong>{{ auth()->user()->name }}</strong><span>Account settings</span></a>
                    </div>
                    
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="icon-button" type="submit" aria-label="Sign out" title="Sign out"><svg class="ic"><use href="#i-logout"/></svg></button>
                    </form>
                </div>
            @endauth
        </aside>
        <div class="drawer-backdrop" data-drawer-backdrop hidden></div>
    @endunless

    <section class="main-panel">
    <div class="center-col">
        @unless(request()->routeIs('login', 'register', 'two-factor.challenge'))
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
                        <span aria-hidden="true"><svg class="ic"><use href="#i-search"/></svg></span>
                        <input id="global-song-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search songs or artists">
                        <button type="submit">Search</button>
                    </form>
                    <button class="icon-button theme-toggle theme-toggle-top" type="button" data-theme-toggle aria-label="Switch between dark and light mode" title="Switch theme"><span class="ti-sun" aria-hidden="true"><svg class="ic"><use href="#i-sun"/></svg></span><span class="ti-moon" aria-hidden="true"><svg class="ic"><use href="#i-moon"/></svg></span></button>
                    @guest
                        <div class="auth-entry-links">
                            <a href="{{ route('login') }}">Sign in</a>
                            <a href="{{ route('register') }}">Register</a>
                        </div>
                    @endguest
                </div>
            </header>
        @endunless
        <main class="{{ request()->routeIs('login', 'register', 'two-factor.challenge') ? 'auth-page-main' : 'page-wrap' }}">
            @unless(request()->routeIs('login', 'register', 'two-factor.challenge'))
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
        @unless(request()->routeIs('login', 'register', 'two-factor.challenge'))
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
@unless(request()->routeIs('login', 'register', 'two-factor.challenge'))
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
                <span class="gp-art" aria-hidden="true"><svg class="ic"><use href="#i-music"/></svg></span>
                <span class="gp-text"><strong id="gp-title"></strong><small id="gp-artist"></small></span>
            </button>
            <div class="gp-controls">
                <button type="button" id="gp-play" aria-label="Play or pause"><svg class="ic ic-fill"><use href="#i-play"/></svg></button>
                <button type="button" id="gp-next-btn" aria-label="Next song"><svg class="ic ic-fill"><use href="#i-skip"/></svg></button>
            </div>
            <div class="gp-progress">
                <span id="gp-time">0:00</span>
                <input type="range" id="gp-seek" min="0" max="1000" value="0" aria-label="Seek">
                <span id="gp-dur">0:00</span>
            </div>
            <input type="range" id="gp-vol" min="0" max="100" value="80" aria-label="Volume">
            <button type="button" id="gp-full" aria-label="Fullscreen"><svg class="ic"><use href="#i-maximize"/></svg></button>
            <button type="button" id="gp-expand" aria-label="Expand player"><svg class="ic"><use href="#i-chevup"/></svg></button>
            <button type="button" id="gp-close" aria-label="Close player"><svg class="ic"><use href="#i-x"/></svg></button>
        </div>
    </div>
@endunless
<script src="{{ asset('js/app.js') }}" defer></script>
@unless(request()->routeIs('login', 'register', 'two-factor.challenge'))
    <script src="{{ asset('js/nav.js') }}" defer></script>
    <script src="{{ asset('js/gp.js') }}" defer></script>
@endunless
@if(request()->routeIs('login', 'register', 'two-factor.challenge'))
    <button class="icon-button theme-toggle theme-toggle-float" type="button" data-theme-toggle aria-label="Switch between dark and light mode" title="Switch theme"><span class="ti-sun" aria-hidden="true"><svg class="ic"><use href="#i-sun"/></svg></span><span class="ti-moon" aria-hidden="true"><svg class="ic"><use href="#i-moon"/></svg></span></button>
@endif
@stack('scripts')
</body>
</html>
