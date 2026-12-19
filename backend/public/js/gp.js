(() => {
    const gp = document.getElementById('gp');
    if (!gp) return;

    const $ = (id) => document.getElementById(id);
    const el = {
        audio: $('gp-audio'), title: $('gp-title'), artist: $('gp-artist'),
        play: $('gp-play'), nextBtn: $('gp-next-btn'), seek: $('gp-seek'),
        time: $('gp-time'), dur: $('gp-dur'), vol: $('gp-vol'), full: $('gp-full'),
        expand: $('gp-expand'), close: $('gp-close'), info: $('gp-info'),
        credit: $('gp-credit'), minimize: $('gp-minimize'), prev: $('gp-prev'), cur: $('gp-current'), next: $('gp-next'),
    };
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const songsBase = gp.dataset.songsUrl;
    const nextUrl = gp.dataset.nextUrl;
    const lobbiesBase = songsBase.replace(/\/songs\/?$/, '/lobbies');
    const state = { durationSent: false, lobbyId: null, song: null, cues: [], active: -2, yt: null, ytReady: null, seeking: false, advancing: false, recorded: false };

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
                            if (e.data === 0) advance(true);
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

    // Host only: tell the room which song is playing (null clears it).
    function announce(songId, paused = false) {
        const room = document.querySelector('#lobby-live[data-lobby-host="1"]');
        if (!room || !csrf) return;
        fetch(`${lobbiesBase}/${room.dataset.lobbyId}/now-playing`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ song_id: songId, paused }),
        }).catch(() => {});
    }

    async function load(id, { autoplay = true, expand = true } = {}) {
        const res = await fetch(`${songsBase}/${id}/data`, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const s = await res.json();

        stopAll();
        state.song = s;
        state.durationSent = false;
        state.cues = s.cues || [];
        state.active = -2;
        state.advancing = false;
        state.recorded = false;
        state.started = false;
        state.lastPlaying = null;
        if (autoplay) announce(s.id);

        el.title.textContent = s.title;
        el.artist.textContent = s.artist;
        el.credit.textContent = s.credit ? '♪ ' + s.credit : '';
        el.credit.href = s.credit_url || '#';
        el.credit.hidden = !s.credit;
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

    async function advance(ended = false) {
        if (state.advancing || !state.song) return;
        state.started = false; // the song is over, don't report it as paused
        state.advancing = true;
        try {
            const r = await fetch(state.lobbyId ? `${lobbiesBase}/${state.lobbyId}/next` : nextUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ song_id: state.song.id }),
            });
            if (!r.ok) { state.lobbyId = null; state.advancing = false; return; }
            const d = await r.json();
            navigate(location.href, { push: false }); // refresh the "Up next" panel
            if (d.next_id) {
                await load(d.next_id, { autoplay: true, expand: gp.classList.contains('gp--full') });
            } else {
                state.advancing = false;
                if (ended) { setMode('mini'); announce(null); } // song finished and nothing is queued
            }
        } catch (e) {
            state.advancing = false;
        }
    }

    /* ---------- draggable mini video ---------- */
    (() => {
        const box = $('gp-video');
        if (!box) return;
        const handle = document.createElement('div');
        handle.className = 'gp-drag';
        handle.title = 'Drag to move. Click to play or pause.';
        box.appendChild(handle);
        const KEY = 'gpVideoPos2';
        const place = (x, y) => {
            const w = box.offsetWidth || 220, h = box.offsetHeight || 124;
            x = Math.min(Math.max(12, x), Math.max(12, document.documentElement.clientWidth - w - 12));
            const bar = document.querySelector('.gp-bar'); y = Math.min(Math.max(12, y), Math.max(12, innerHeight - (bar ? bar.offsetHeight : 66) - h - 14));
            box.style.left = x + 'px'; box.style.top = y + 'px';
            box.style.right = 'auto'; box.style.bottom = 'auto';
        };
        try { const p = JSON.parse(localStorage.getItem(KEY) || 'null'); if (p) place(p.x, p.y); } catch (e) {}
        let sx = 0, sy = 0, ox = 0, oy = 0, moved = false, active = false;
        handle.addEventListener('pointerdown', (e) => {
            if (e.button !== 0) return;
            const r = box.getBoundingClientRect();
            sx = e.clientX; sy = e.clientY; ox = r.left; oy = r.top;
            moved = false; active = true;
            handle.setPointerCapture(e.pointerId);
            handle.classList.add('is-drag');
        });
        handle.addEventListener('pointermove', (e) => {
            if (!active) return;
            const dx = e.clientX - sx, dy = e.clientY - sy;
            if (!moved && Math.hypot(dx, dy) < 5) return;
            moved = true;
            place(ox + dx, oy + dy);
        });
        handle.addEventListener('pointerup', () => {
            if (!active) return;
            active = false;
            handle.classList.remove('is-drag');
            if (moved) {
                const r = box.getBoundingClientRect();
                try { localStorage.setItem(KEY, JSON.stringify({ x: r.left, y: r.top })); } catch (e) {}
            } else if (api.playing()) api.pause(); else api.play();
        });
        handle.addEventListener('pointercancel', () => { active = false; handle.classList.remove('is-drag'); });
        new MutationObserver(() => { if (gp.classList.contains('gp--mini') && box.style.left) { const r = box.getBoundingClientRect(); place(r.left, r.top); } }).observe(gp, { attributes: true, attributeFilter: ['class'] });
        window.addEventListener('resize', () => {
            if (box.style.left && gp.classList.contains('gp--mini')) { const r = box.getBoundingClientRect(); place(r.left, r.top); }
        });
    })();

    /* ---------- controls ---------- */
    el.audio.addEventListener('play', record);
    el.audio.addEventListener('ended', () => advance(true));
    el.play.addEventListener('click', () => (api.playing() ? api.pause() : api.play()));
    el.nextBtn.addEventListener('click', () => advance(false));
    el.seek.addEventListener('pointerdown', () => { state.seeking = true; });
    el.seek.addEventListener('pointerup', () => { state.seeking = false; });
    el.seek.addEventListener('input', () => api.seek((el.seek.value / 1000) * api.duration()));
    el.vol.addEventListener('input', () => api.volume(Number(el.vol.value)));
    el.expand.addEventListener('click', () => setMode(gp.classList.contains('gp--full') ? 'mini' : 'full'));
    el.info.addEventListener('click', () => setMode('full'));
    el.minimize.addEventListener('click', () => setMode('mini'));
    el.full.addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else { setMode('full'); gp.requestFullscreen?.(); }
    });
    el.close.addEventListener('click', () => {
        announce(null);
        stopAll();
        state.song = null;
        gp.classList.add('gp--hidden');
        document.body.classList.remove('gp-open');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && gp.classList.contains('gp--full') && !document.fullscreenElement) setMode('mini');
    });
    api.volume(Number(el.vol.value));

    // Saves a song's real length the first time it's known, and fills the Length column.
    function saveDuration(seconds) {
        if (!csrf || !state.song) return;
        const id = state.song.id;
        fetch(`${songsBase}/${id}/duration`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ seconds }),
        })
            .then((r) => (r.ok ? r.json() : null))
            .then((d) => {
                if (!d) return;
                const text = String(Math.floor(d.seconds / 60)).padStart(2, '0') + ':' + String(d.seconds % 60).padStart(2, '0');
                document.querySelectorAll(`.song-row a[href$="/songs/${id}"]`).forEach((a) => {
                    const len = a.closest('.song-row')?.querySelector('.song-length');
                    if (len) len.textContent = text;
                });
            })
            .catch(() => {});
    }

    function trackDuration() {
        if (!state.song || state.song.duration || state.durationSent) return;
        const d = Math.round(api.duration());
        if (d > 0) {
            state.durationSent = true;
            state.song.duration = d;
            saveDuration(d);
        }
    }

    // Tells the server what this person is playing, so the admin dashboard can show it live.
    function ping(playing) {
        if (!csrf) return;
        fetch(`${songsBase.replace(/\/songs\/?$/, '')}/now-playing/ping`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ playing, song_id: playing ? state.song?.id : null }),
        }).catch(() => {});
    }

    function heartbeat() {
        const playing = !!state.song && api.playing();
        if (playing && (state.pingSong !== state.song.id || Date.now() - (state.pingAt || 0) > 10000)) {
            state.pingSong = state.song.id;
            state.pingAt = Date.now();
            state.pinging = true;
            ping(true);
        } else if (!playing && state.pinging) {
            state.pinging = false;
            state.pingSong = null;
            ping(false);
        }
    }

    function markNowPlaying() {
        const room = document.getElementById('lobby-live');
        const isMember = !!room && room.dataset.lobbyHost === '0';
        const id = state.song ? String(state.song.id) : null;
        const playing = id !== null && api.playing();
        document.querySelectorAll('[data-song-id]').forEach((row) => {
            let now;
            let active;
            if (isMember && row.closest('#lobby-live')) {
                now = row.dataset.remoteNow === '1'; // follows the host's song
                active = now && row.dataset.remotePaused !== '1';
            } else {
                now = id !== null && row.dataset.songId === id; // your own player
                active = now && playing;
            }
            row.classList.toggle('is-now', now);
            row.classList.toggle('is-playing', active);
        });
    }

    setInterval(() => {
        markNowPlaying();
        heartbeat();
        trackDuration();
        if (state.song) {
            const p = api.playing();
            if (p && !state.started) { state.started = true; state.lastPlaying = true; }
            else if (state.started && p !== state.lastPlaying) {
                state.lastPlaying = p;
                announce(state.song.id, !p); // only does anything for the host
            }
        }
        if (!state.song) return;
        const cur = api.current();
        const dur = api.duration();
        syncLyrics(cur);
        if (!state.seeking) el.seek.value = dur ? (cur / dur) * 1000 : 0;
        el.seek.style.setProperty('--p', (el.seek.value / 10) + '%');
        el.vol.style.setProperty('--p', el.vol.value + '%');
        el.time.textContent = fmt(cur);
        el.dur.textContent = fmt(dur);
        { const pl = api.playing(); if (el.play.dataset.s !== String(pl)) { el.play.dataset.s = String(pl); el.play.innerHTML = '<svg class="ic ic-fill"><use href="#i-' + (pl ? 'pause' : 'play') + '"/></svg>'; } }
    }, 250);

    /* ---------- soft navigation (keeps the music alive) ---------- */
    function swapPart(doc, selector) {
        const a = document.querySelector(selector);
        const b = doc.querySelector(selector);
        if (a && b) a.replaceWith(document.importNode(b, true));
    }

    // Opens any dialog marked data-autoshow, then tells the server it was seen.
    function showAutoDialogs() {
        document.querySelectorAll('dialog[data-autoshow]').forEach((d) => {
            if (d.open) return;
            d.showModal();
            const url = d.dataset.dismissUrl;
            if (url && csrf) {
                fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } }).catch(() => {});
            }
        });
    }

    // Green status notices fade out by themselves. Error notices stay.
    function hideNotices() {
        document.querySelectorAll('.notice:not(.notice-error):not([data-timer])').forEach((n) => {
            n.dataset.timer = '1';
            setTimeout(() => {
                n.classList.add('notice-hide');
                setTimeout(() => n.remove(), 400);
            }, 4000);
        });
    }

    async function navigate(url, { push = true, init } = {}) {
        let res;
        try {
            res = await fetch(url, { headers: { 'Accept': 'text/html,application/xhtml+xml', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf || '' }, ...init });
        } catch (e) {
            location.href = url;
            return;
        }
        const finalUrl = new URL(res.url);
        const isHtml = (res.headers.get('content-type') || '').includes('text/html');
        if (!res.ok || !isHtml || /^\/(login|register)\/?$/.test(finalUrl.pathname)) {
            location.href = init?.method === 'POST' && !/^\/(login|register)\/?$/.test(finalUrl.pathname) ? location.href : res.url;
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

        // Right column (playlists, lobby): swap, add or remove it to match the new page.
        {
            const oldRail = document.querySelector('.rail-col');
            const newRail = doc.querySelector('.rail-col');
            if (oldRail && newRail) oldRail.replaceWith(document.importNode(newRail, true));
            else if (newRail) document.querySelector('.main-panel')?.appendChild(document.importNode(newRail, true));
            else if (oldRail) oldRail.remove();
        }

        // Up next bar (above the search bar): swap, add or remove it to match the new page.
        {
            const oldBar = document.querySelector('.upnext-bar');
            const newBar = doc.querySelector('.upnext-bar');
            if (oldBar && newBar) oldBar.replaceWith(document.importNode(newBar, true));
            else if (newBar) document.querySelector('.center-col')?.prepend(document.importNode(newBar, true));
            else if (oldBar) oldBar.remove();
        }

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
        hideNotices();
        showAutoDialogs();
    }

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;

        const m = url.pathname.match(/^\/songs\/(\d+)\/?$/);
        if (m) {
            e.preventDefault();
            state.lobbyId = a.closest('[data-lobby-id]')?.dataset.lobbyId || null;
            load(m[1]);
            return;
        }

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

    showAutoDialogs();

    hideNotices();

    // Admin dashboard: refresh the live panels every 4 seconds.
    setInterval(async () => {
        const live = document.getElementById('admin-live');
        if (!live || document.hidden) return;
        try {
            const res = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok || new URL(res.url).pathname !== location.pathname) return;
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.getElementById('admin-live');
            if (fresh) live.replaceWith(document.importNode(fresh, true));
        } catch (e) { /* try again next tick */ }
    }, 4000);

    // Opened /songs/{id} directly (or refreshed): load it into the player.
    const auto = document.querySelector('[data-gp-autoload]');
    if (auto) load(auto.dataset.gpAutoload, { autoplay: false, expand: true });
})();