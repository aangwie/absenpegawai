import './bootstrap';
import './theme';
import './searchable-select';
import './sidebar';
import './password-toggle';
import './csrf';
import './update-terminal';
import './lightbox';
import './bulk-delete';
import './geofence-map';
import './documentation';
import './dashboard';

/*
 * Progressive Web App
 * -------------------
 * Register the service worker and handle the install prompt.
 */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Service worker tidak tersedia (mis. koneksi belum HTTPS).
        });
    });
}

let deferredPrompt = null;
const installButtons = document.querySelectorAll('[data-pwa-install]');

const showInstallButtons = () => installButtons.forEach((button) => button.classList.remove('hidden'));
const hideInstallButtons = () => installButtons.forEach((button) => button.classList.add('hidden'));

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredPrompt = event;
    showInstallButtons();
});

installButtons.forEach((button) => {
    button.addEventListener('click', async () => {
        if (!deferredPrompt) {
            return;
        }

        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        hideInstallButtons();
    });
});

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    hideInstallButtons();
});

/*
 * Jam digital (WIB) untuk elemen [data-live-clock].
 */
const liveClocks = document.querySelectorAll('[data-live-clock]');

if (liveClocks.length > 0) {
    const tick = () => {
        const time = new Date().toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        });

        liveClocks.forEach((clock) => {
            clock.textContent = time;
        });
    };

    tick();
    window.setInterval(tick, 1000);
}

/*
 * Indikator offline.
 */
const offlineBanner = document.getElementById('offline-banner');

const syncOnlineState = () => {
    if (offlineBanner) {
        offlineBanner.classList.toggle('hidden', navigator.onLine);
    }
};

window.addEventListener('online', syncOnlineState);
window.addEventListener('offline', syncOnlineState);
syncOnlineState();

/*
 * Tutup dropdown <details> ketika klik di luar.
 */
document.addEventListener('click', (event) => {
    document.querySelectorAll('details[open]').forEach((details) => {
        if (!details.contains(event.target)) {
            details.removeAttribute('open');
        }
    });
});

