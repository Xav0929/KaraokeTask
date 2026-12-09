(() => {
    const gp = document.getElementById('gp');
    if (!gp) return;

    const $ = (id) => document.getElementById(id);
    const el = {
        audio: $('gp-audio'), title: $('gp-title'), artist: $('gp-artist'),
        play: $('gp-play'), nextBtn: $('gp-next-btn'), seek: $('gp-seek'),
        time: $('gp-time'), dur: $('gp-dur'), vol: $('gp-vol'), full: $('gp-full'),
        expand: $('gp-expand'), close: $('gp-close'), info: $('gp-info'),
        minimize: $('gp-minimize'), prev: $('gp-prev'), cur: $('gp-current'), next: $('gp-next'),
    };
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const songsBase = gp.dataset.songsUrl;
    const nextUrl = gp.dataset.nextUrl;
    const state = { song: null, cues: [], active: -2, yt: null, ytReady: null, seeking: false, advancing: false, recorded: false };

    const kind = () => state.song?.provider === 'youtube' ? 'yt'
        : state.song?.provider === 'licensed_url' ? 'audio' : 'none';
    const fmt = (s) => { s = Math.max(0, Math.floor(s || 0)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };

    const api = {
        playing: () => kind() === 'yt' ? state.yt?.getPlayerState?.() === 1 : kind() === 'audio' ? !el.audio.paused : false,
        play: () => { if (kind() === 'yt') state.yt?.playVideo?.(); else if (kind() === 'audio') el.audio.play().catch(() => {}); },
        pause: () => { if (kind() === 'yt') state.yt?.pauseVideo?.(); else if (kind() === 'audio') el.audio.pause(); },
        current: () => kind() === 'yt' ? (state.yt?.getCurrentTime?.() || 0) : (el.audio.currentTime || 0),
        duration: () => kind() === 'yt' ? (state.yt?.getDuration?.() || 0) : (el.audio.duration || 0),
        seek: (t) => { if (kind() === 'yt') state.yt?.seekTo?.(t, true); else if (kind() === 'audio') el.audio.currentTime = t; },
        volume: (v) => { el.audio.volume = v / 100; state.yt?.setVolume?.(v); },
    };

    /* ---------- mode ---------- */
    function setMode(mode) {
        gp.classList.toggle('gp--full', mode === 'full');
        gp.classList.toggle('gp--mini', mode !== 'full');
    }

    /* ---------- lyrics ---------- */
    function syncLyrics(t, force = false) {
        const ms = t * 1000;
        let idx = -1;
        state.cues.forEach((c, i) => { if (c.t <= ms) idx = i; });
        if (idx === state.active && !force) return;
        state.active = idx;
        const text = (i) => state.cues[i]?.text || '';
        el.prev.textContent = idx > 0 ? text(idx - 1) : '';
        el.cur.textContent = idx >= 0 ? text(idx) : (state.cues.length ? '♪' : '');
        el.next.textContent = text(idx + 1);
    }

    /* ---------- YouTube ---------- */
    function ensureYt() {
        if (state.ytReady) return state.ytReady;
        state.ytReady = new Promise((resolve) => {
            window.onYouTubeIframeAPIReady = () => {
                state.yt = new YT.Player('gp-yt', {
                    width: '100%', height: '100%',
                    playerVars: { playsinline: 1, rel: 0, controls: 0, disablekb: 1, modestbranding: 1 },
                    events: {
                        onReady: () => { state.yt.setVolume(Number(el.vol.value)); resolve(); },
                        onStateChange: (e) => {
                            if (e.data === 1) record();
                            if (e.data === 0) advance();
                        },
                    },
                });
            };
            const s = document.createElement('script');
            s.src = 'https://www.youtube.com/iframe_api';
            document.head.appendChild(s);
        });
        return state.ytReady;
    }

    /* ---------- playback ---------- */
    function stopAll() {
        el.audio.pause();
        el.audio.removeAttribute('src');
        el.audio.load();
        state.yt?.stopVideo?.();
    }

    function record() {
        if (state.recorded || !state.song || !csrf) return;
        state.recorded = true;
        fetch(`${songsBase}/${state.song.id}/play`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        }).catch(() => { state.recorded = false; });
    }

    async function load(id, { autoplay = true, expand = true } = {}) {
        const res = await fetch(`${songsBase}/${id}/data`, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const s = await res.json();

        stopAll();
        state.song = s;
        state.cues = s.cues || [];
        state.active = -2;
        state.advancing = false;
        state.recorded = false;

        el.title.textContent = s.title;
        el.artist.textContent = s.artist;
        gp.dataset.kind = kind();
        gp.classList.remove('gp--hidden');
        document.body.classList.add('gp-open');
        setMode(expand ? 'full' : 'mini');

        if (kind() === 'audio') {
            el.audio.src = s.reference;
            el.audio.load();
            if (autoplay) el.audio.play().catch(() => {});
        } else if (kind() === 'yt') {
            await ensureYt();
            if (autoplay) state.yt.loadVideoById(s.reference);
            else state.yt.cueVideoById(s.reference);
        }

        syncLyrics(0, true);
        if (kind() === 'none') el.cur.textContent = 'No playback source for this song yet.';
    }

    async function advance() {
        if (state.advancing || !state.song) return;
        state.advancing = true;
        try {
            const r = await fetch(nextUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ song_id: state.song.id }),
            });
            const d = await r.json();
            navigate(location.href, { push: false }); // refresh the "Up next" panel
            if (d.next_id) {
                await load(d.next_id, { autoplay: true, expand: gp.classList.contains('gp--full') });
            } else {
                state.advancing = false;
            }
        } catch (e) {
            state.advancing = false;
        }
    }

    /* ---------- controls ---------- */
    el.audio.addEventListener('play', record);
    el.audio.addEventListener('ended', advance);
    el.play.addEventListener('click', () => (api.playing() ? api.pause() : api.play()));
    el.nextBtn.addEventListener('click', advance);
    el.seek.addEventListener('pointerdown', () => { state.seeking = true; });
    el.seek.addEventListener('pointerup', () => { state.seeking = false; });
    el.seek.addEventListener('input', () => api.seek((el.seek.value / 1000) * api.duration()));
    el.vol.addEventListener('input', () => api.volume(Number(el.vol.value)));
    el.expand.addEventListener('click', () => setMode('full'));
    el.info.addEventListener('click', () => setMode('full'));
    el.minimize.addEventListener('click', () => setMode('mini'));
    el.full.addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else gp.requestFullscreen?.();
    });
    el.close.addEventListener('click', () => {
        stopAll();
        state.song = null;
        gp.classList.add('gp--hidden');
        document.body.classList.remove('gp-open');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && gp.classList.contains('gp--full') && !document.fullscreenElement) setMode('mini');
    });
    api.volume(Number(el.vol.value));

    setInterval(() => {
        if (!state.song) return;
        const cur = api.current();
        const dur = api.duration();
        syncLyrics(cur);
        if (!state.seeking) el.seek.value = dur ? (cur / dur) * 1000 : 0;
        el.time.textContent = fmt(cur);
        el.dur.textContent = fmt(dur);
        el.play.textContent = api.playing() ? '❚❚' : '▶';
    }, 250);

    /* ---------- soft navigation (keeps the music alive) ---------- */
    function swapPart(doc, selector) {
        const a = document.querySelector(selector);
        const b = doc.querySelector(selector);
        if (a && b) a.replaceWith(document.importNode(b, true));
    }

    async function navigate(url, { push = true, init } = {}) {
        let res;
        try {
            res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf || '' }, ...init });
        } catch (e) {
            location.href = url;
            return;
        }
        const finalUrl = new URL(res.url);
        const isHtml = (res.headers.get('content-type') || '').includes('text/html');
        if (!res.ok || !isHtml || /^\/(login|register)\/?$/.test(finalUrl.pathname)) {
            location.href = res.url;
            return;
        }
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        // Pages with their own inline scripts (e.g. some admin pages) need a full load.
        if (!doc.querySelector('main.page-wrap') || doc.querySelectorAll('body > script:not([src])').length) {
            location.href = res.url;
            return;
        }

        document.title = doc.title;
        swapPart(doc, 'main.page-wrap');
        swapPart(doc, '.breadcrumbs');
        swapPart(doc, '.topbar-actions');

        // Sidebar: keep the header (nav.js holds references to it), swap the rest.
        const side = document.getElementById('app-sidebar');
        const newSide = doc.getElementById('app-sidebar');
        if (side && newSide) {
            [...side.children].forEach((c) => { if (!c.classList.contains('sidebar-header')) c.remove(); });
            [...newSide.children].forEach((c) => {
                if (!c.classList.contains('sidebar-header')) side.appendChild(document.importNode(c, true));
            });
        }

        if (push) history.pushState({}, '', res.url);
        document.scrollingElement && (document.scrollingElement.scrollTop = 0);
        document.querySelector('.main-panel')?.scrollTo?.(0, 0);
    }

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;

        const m = url.pathname.match(/^\/songs\/(\d+)\/?$/);
        if (m) { e.preventDefault(); load(m[1]); return; }

        if (/^\/logout\/?$/.test(url.pathname)) return;
        if (url.hash && url.pathname === location.pathname && url.search === location.search) return;
        e.preventDefault();
        navigate(url.href);
    });

    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (!(f instanceof HTMLFormElement) || e.defaultPrevented) return;
        const action = new URL(f.getAttribute('action') || location.href, location.href);
        if (action.origin !== location.origin || /\/logout\/?$/.test(action.pathname)) return;

        e.preventDefault();
        const data = new FormData(f);
        if (e.submitter?.name) data.append(e.submitter.name, e.submitter.value);

        const keepOpen = f.hasAttribute('data-no-reopen') ? null : f.closest('dialog')?.id;
        const reopen = () => { if (keepOpen) document.getElementById(keepOpen)?.showModal(); };

        if ((f.getAttribute('method') || 'get').toLowerCase() === 'get') {
            const u = new URL(action);
            [...data.entries()].forEach(([k, v]) => { if (typeof v === 'string') u.searchParams.set(k, v); });
            navigate(u.href).then(reopen);
        } else {
            navigate(action.href, { init: { method: 'POST', body: data } }).then(reopen);
        }
    });

    window.addEventListener('popstate', () => navigate(location.href, { push: false }));

    // Lobby page: refresh the shared queue every 5 seconds without touching the player.
    setInterval(async () => {
        const live = document.getElementById('lobby-live');
        if (!live || document.hidden || document.querySelector('dialog[open], details[open]')) return;
        try {
            const res = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok || new URL(res.url).pathname !== location.pathname) return;
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.getElementById('lobby-live');
            if (fresh) live.replaceWith(document.importNode(fresh, true));
            else navigate(location.href, { push: false }); // room was closed or you left it
        } catch (e) { /* ignore, try again next tick */ }
    }, 5000);

    // Opened /songs/{id} directly (or refreshed): load it into the player.
    const auto = document.querySelector('[data-gp-autoload]');
    if (auto) load(auto.dataset.gpAutoload, { autoplay: false, expand: true });
})();