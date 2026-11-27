/*
 * Terminal log update
 * -------------------
 * Menampilkan log hasil update / push / perintah artisan pada halaman
 * pengaturan. Log diambil dari endpoint JSON dan disegarkan otomatis
 * tanpa perlu memuat ulang halaman.
 */
const TERMINAL_REFRESH_INTERVAL = 5000;

const formatClock = () =>
    new Date().toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });

const bootTerminal = (terminal) => {
    const output = terminal.querySelector('[data-terminal-output]');
    const refreshButton = terminal.querySelector('[data-terminal-refresh]');
    const autoToggle = terminal.querySelector('[data-terminal-auto]');
    const updatedLabel = terminal.querySelector('[data-terminal-updated]');
    const url = terminal.dataset.logUrl;
    const emptyText = terminal.dataset.emptyText || 'Belum ada log.';

    if (!output || !url) {
        return;
    }

    let timer = null;
    let lastLog = null;

    const isNearBottom = () => output.scrollHeight - output.scrollTop - output.clientHeight < 48;

    const render = (log) => {
        if (log === lastLog) {
            return;
        }

        const follow = isNearBottom();
        lastLog = log;
        output.textContent = log.trim() !== '' ? log : emptyText;

        if (follow) {
            output.scrollTop = output.scrollHeight;
        }
    };

    const refresh = async () => {
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            render(String(data?.log || ''));

            if (updatedLabel) {
                updatedLabel.textContent = data?.updated_at
                    ? `Diperbarui ${data.updated_at}`
                    : `Diperbarui ${formatClock()}`;
            }
        } catch (error) {
            // Offline / server tidak merespons: biarkan log terakhir.
        }
    };

    const stop = () => {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const start = () => {
        stop();

        if (autoToggle && !autoToggle.checked) {
            return;
        }

        if (document.visibilityState !== 'visible') {
            return;
        }

        timer = window.setInterval(refresh, TERMINAL_REFRESH_INTERVAL);
    };

    refreshButton?.addEventListener('click', refresh);

    autoToggle?.addEventListener('change', () => {
        if (autoToggle.checked) {
            refresh();
            start();
        } else {
            stop();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            refresh();
            start();
        } else {
            stop();
        }
    });

    output.scrollTop = output.scrollHeight;
    start();
};

document.querySelectorAll('[data-update-terminal]').forEach(bootTerminal);
