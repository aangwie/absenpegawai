/*
 * Hitung mundur sesi lembur.
 *
 * Sesi melewati tiga fase tanpa perlu memuat ulang halaman:
 *   1. menunggu  -> hitung mundur penuh, tombol "Akhiri Lembur" nonaktif
 *   2. berjalan  -> hitung mundur sisa waktu, tombol aktif
 *   3. berakhir  -> 00:00:00, tombol nonaktif (sesi berhenti otomatis)
 */
const formatCountdown = (totalSeconds) => {
    const seconds = Math.max(0, Math.floor(totalSeconds));
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const rest = seconds % 60;

    return [hours, minutes, rest].map((value) => String(value).padStart(2, '0')).join(':');
};

const formatDuration = (totalMinutes) => {
    const minutes = Math.max(0, Math.round(totalMinutes));
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (minutes === 0) {
        return '0 mnt';
    }

    if (hours === 0) {
        return `${rest} mnt`;
    }

    return rest === 0 ? `${hours} jam` : `${hours} jam ${rest} mnt`;
};

const formatTime = (date) =>
    date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false });

document.querySelectorAll('[data-overtime-timer]').forEach((panel) => {
    const start = new Date(panel.dataset.start || '');
    const deadline = new Date(panel.dataset.deadline || '');
    const approvedMinutes = Number(panel.dataset.approvedMinutes || 0);
    const approvedLabel = panel.dataset.approvedLabel || '';

    const display = panel.querySelector('[data-overtime-remaining]');
    const status = panel.querySelector('[data-overtime-status]');
    const used = panel.querySelector('[data-overtime-used]');
    const progress = panel.querySelector('[data-overtime-progress]');
    const progressLabel = panel.querySelector('[data-overtime-progress-label]');
    const badge = panel.querySelector('[data-overtime-badge]');
    const finishButton = panel.querySelector('[data-overtime-finish]');
    const finishHint = panel.querySelector('[data-overtime-finish-hint]');

    if (!display || Number.isNaN(deadline.getTime())) {
        return;
    }

    const hasStart = !Number.isNaN(start.getTime());
    let timer = null;
    let expired = false;

    const setProgress = (minutes) => {
        const ratio = approvedMinutes > 0 ? Math.min(1, Math.max(0, minutes / approvedMinutes)) : 0;

        if (used) {
            used.textContent = `Terpakai ${formatDuration(minutes)} dari ${approvedLabel}`;
        }

        if (progress) {
            progress.style.width = `${Math.round(ratio * 100)}%`;
        }

        if (progressLabel) {
            progressLabel.textContent = `${Math.round(ratio * 100)}%`;
        }
    };

    const setFinishEnabled = (enabled) => {
        if (!finishButton) {
            return;
        }

        finishButton.disabled = !enabled;
        finishButton.classList.toggle('cursor-not-allowed', !enabled);
        finishButton.classList.toggle('opacity-50', !enabled);
    };

    const markRunning = () => {
        panel.dataset.state = 'running';
        setFinishEnabled(true);

        if (badge) {
            badge.textContent = 'Lembur berjalan';
        }

        if (finishHint) {
            finishHint.classList.add('hidden');
        }
    };

    const markExpired = () => {
        if (expired) {
            return;
        }

        expired = true;
        window.clearInterval(timer);

        panel.dataset.state = 'expired';
        display.textContent = formatCountdown(0);
        setFinishEnabled(false);

        if (badge) {
            badge.textContent = 'Waktu habis';
        }

        if (status) {
            status.textContent = `Waktu lembur berakhir otomatis pukul ${formatTime(deadline)}. Rekap lembur ${approvedLabel} sesuai jam yang disetujui admin.`;
        }

        setProgress(approvedMinutes);
    };

    const tick = () => {
        const now = Date.now();

        if (now >= deadline.getTime()) {
            markExpired();
            return;
        }

        const remaining = Math.ceil((deadline.getTime() - now) / 1000);
        display.textContent = formatCountdown(remaining);

        if (hasStart && now < start.getTime()) {
            // Belum masuk waktu lembur: tampilkan durasi penuh & tombol nonaktif.
            panel.dataset.state = 'waiting';
            setFinishEnabled(false);
            setProgress(0);

            if (badge) {
                badge.textContent = 'Menunggu dimulai';
            }

            if (status) {
                status.textContent = `Lembur dimulai pukul ${formatTime(start)} (${formatDuration((start.getTime() - now) / 60000)} lagi) dan berakhir pukul ${formatTime(deadline)}.`;
            }

            return;
        }

        markRunning();

        const elapsedMinutes = Math.min(
            approvedMinutes,
            Math.max(0, (now - (hasStart ? start.getTime() : deadline.getTime())) / 60000)
        );

        setProgress(elapsedMinutes);

        if (status) {
            status.textContent = `Lembur berjalan sampai pukul ${formatTime(deadline)}. Tekan "Akhiri Lembur" bila sudah selesai.`;
        }
    };

    if (panel.dataset.state !== 'ended') {
        timer = window.setInterval(tick, 1000);
        tick();
    }
});

