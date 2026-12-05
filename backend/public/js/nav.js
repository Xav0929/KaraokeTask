(() => {
    const sidebar = document.getElementById('app-sidebar');
    const openButton = document.querySelector('[data-drawer-open]');
    const closeButton = document.querySelector('[data-drawer-close]');
    const backdrop = document.querySelector('[data-drawer-backdrop]');

    if (!sidebar || !openButton || !closeButton || !backdrop) {
        return;
    }

    const desktopMedia = window.matchMedia('(min-width: 821px)');

    function syncInert() {
        const isOpen = document.body.classList.contains('drawer-open');
        const shouldInert = !desktopMedia.matches && !isOpen;
        if ('inert' in sidebar) {
            sidebar.inert = shouldInert;
        }
    }

    function openDrawer() {
        document.body.classList.add('drawer-open');
        openButton.setAttribute('aria-expanded', 'true');
        backdrop.hidden = false;
        syncInert();
        closeButton.focus();
    }

    function closeDrawer(restoreFocus = false) {
        if (!document.body.classList.contains('drawer-open')) {
            syncInert();
            return;
        }
        document.body.classList.remove('drawer-open');
        openButton.setAttribute('aria-expanded', 'false');
        backdrop.hidden = true;
        syncInert();
        if (restoreFocus && !desktopMedia.matches) {
            openButton.focus();
        }
    }

    openButton.addEventListener('click', () => {
        if (document.body.classList.contains('drawer-open')) {
            closeDrawer(true);
        } else {
            openDrawer();
        }
    });

    closeButton.addEventListener('click', () => closeDrawer(true));
    backdrop.addEventListener('click', () => closeDrawer(true));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('drawer-open')) {
            closeDrawer(true);
        }
    });

    sidebar.addEventListener('click', (event) => {
        if (!desktopMedia.matches && event.target.closest('a[href]')) {
            closeDrawer(false);
        }
    });

    if (typeof desktopMedia.addEventListener === 'function') {
        desktopMedia.addEventListener('change', (event) => {
            if (event.matches) {
                closeDrawer(false);
            } else {
                syncInert();
            }
        });
    }

    syncInert();
})();
