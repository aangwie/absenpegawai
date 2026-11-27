/*
 * Sidebar
 * -------
 * Desktop : minimize / maximize (disimpan di localStorage).
 * Mobile  : drawer off-canvas yang dibuka lewat tombol hamburger.
 */
const SIDEBAR_STORAGE_KEY = 'absen.sidebar';
const DESKTOP_QUERY = '(min-width: 64rem)';

const root = document.documentElement;
const shell = document.querySelector('[data-sidebar-shell]');

const isDesktop = () => window.matchMedia(DESKTOP_QUERY).matches;

const syncCollapseControls = (collapsed) => {
    const label = collapsed ? 'Tampilkan menu' : 'Sembunyikan menu';

    document.querySelectorAll('[data-sidebar-collapse]').forEach((button) => {
        button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        button.setAttribute('title', label);
        button.setAttribute('aria-label', label);
    });
};

const setCollapsed = (collapsed, persist = true) => {
    root.dataset.sidebar = collapsed ? 'collapsed' : 'expanded';
    syncCollapseControls(collapsed);

    if (persist) {
        try {
            localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? 'collapsed' : 'expanded');
        } catch (error) {
            // localStorage bisa diblokir pada mode privat.
        }
    }
};

const syncDrawerState = (open) => {
    document.querySelectorAll('[data-sidebar-open]').forEach((button) => {
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
};

const openDrawer = () => {
    root.dataset.drawer = 'open';
    syncDrawerState(true);
};

const closeDrawer = () => {
    delete root.dataset.drawer;
    syncDrawerState(false);
};

const bootSidebar = () => {
    if (!shell) {
        return;
    }

    const stored = (() => {
        try {
            return localStorage.getItem(SIDEBAR_STORAGE_KEY);
        } catch (error) {
            return null;
        }
    })();

    setCollapsed(stored === 'collapsed', false);

    document.querySelectorAll('[data-sidebar-open]').forEach((button) => {
        button.addEventListener('click', openDrawer);
    });

    document.querySelectorAll('[data-sidebar-close], [data-sidebar-overlay]').forEach((element) => {
        element.addEventListener('click', closeDrawer);
    });

    document.querySelectorAll('[data-sidebar-collapse]').forEach((button) => {
        button.addEventListener('click', () => {
            setCollapsed(root.dataset.sidebar !== 'collapsed');
        });
    });

    // Tutup drawer setelah memilih menu.
    document.querySelectorAll('[data-sidebar-link]').forEach((link) => {
        link.addEventListener('click', () => {
            if (!isDesktop()) {
                closeDrawer();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeDrawer();
        }
    });

    window.matchMedia(DESKTOP_QUERY).addEventListener('change', (event) => {
        if (event.matches) {
            closeDrawer();
        }
    });
};

bootSidebar();
