/*
 * CSRF guard
 * ----------
 * 1. Menyisipkan token ke semua form non-GET yang belum punya `_token`
 *    (termasuk form yang dibuat dinamis lewat JavaScript).
 * 2. Menambahkan header `X-CSRF-TOKEN` pada semua permintaan fetch/axios.
 * 3. Menyegarkan token otomatis saat halaman dipulihkan dari bfcache
 *    (penyebab umum "419 Page Expired" pada aplikasi PWA).
 */
const CSRF_META = 'meta[name="csrf-token"]';
const TOKEN_ENDPOINT = '/csrf-token';

const csrfMeta = () => document.querySelector(CSRF_META);

const csrfToken = () => csrfMeta()?.getAttribute('content') || '';

const applyToken = (token) => {
    if (!token) {
        return;
    }

    csrfMeta()?.setAttribute('content', token);

    document.querySelectorAll('input[name="_token"]').forEach((input) => {
        input.value = token;
    });
};

const isSafeMethod = (method) => ['GET', 'HEAD', 'OPTIONS'].includes(String(method || 'GET').toUpperCase());

const ensureFormToken = (form) => {
    if (!(form instanceof HTMLFormElement) || isSafeMethod(form.getAttribute('method'))) {
        return;
    }

    let input = form.querySelector('input[name="_token"]');

    if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.name = '_token';
        form.appendChild(input);
    }

    if (!input.value) {
        input.value = csrfToken();
    }
};

// Tangkap semua submit (termasuk form yang dibuat setelah halaman dimuat).
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement) {
        ensureFormToken(event.target);
    }
}, true);

// Sinkronkan token pada form yang sudah ada saat halaman siap.
const syncExistingForms = () => {
    document.querySelectorAll('form').forEach(ensureFormToken);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', syncExistingForms);
} else {
    syncExistingForms();
}

// Tambahkan header CSRF pada semua permintaan fetch non-GET.
if (typeof window.fetch === 'function' && !window.fetch.csrfPatched) {
    const originalFetch = window.fetch.bind(window);

    const patchedFetch = (input, init = {}) => {
        const request = input instanceof Request ? input : null;
        const method = (init.method || request?.method || 'GET').toUpperCase();

        if (!isSafeMethod(method)) {
            const headers = new Headers(init.headers || request?.headers || {});

            if (!headers.has('X-CSRF-TOKEN')) {
                headers.set('X-CSRF-TOKEN', csrfToken());
            }

            init = { ...init, headers, credentials: init.credentials || 'same-origin' };
        }

        return originalFetch(input, init);
    };

    patchedFetch.csrfPatched = true;
    window.fetch = patchedFetch;
}

// Segarkan token setelah halaman dipulihkan dari bfcache / tab lama.
const refreshToken = async () => {
    try {
        const response = await window.fetch(TOKEN_ENDPOINT, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
            credentials: 'same-origin',
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();

        if (data?.token) {
            applyToken(data.token);
        }
    } catch (error) {
        // Offline / server tidak merespons: biarkan token lama.
    }
};

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        refreshToken();
    }
});

let hiddenSince = null;

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
        hiddenSince = Date.now();

        return;
    }

    // Kembali ke tab setelah lama tidak aktif (PWA sering kehilangan sesi).
    if (hiddenSince && Date.now() - hiddenSince > 20 * 60 * 1000) {
        refreshToken();
    }

    hiddenSince = null;
});

window.refreshCsrfToken = refreshToken;
