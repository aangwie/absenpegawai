/*
 * Absensi: kamera, pratinjau, dan kompresi foto sebelum upload.
 */
const dialog = document.getElementById('camera-dialog');
const video = dialog?.querySelector('[data-camera-video]');
const errorBox = dialog?.querySelector('[data-camera-error]');
const captureButton = dialog?.querySelector('[data-camera-capture]');

let activeForm = null;
let activeInput = null;
let stream = null;

const setError = (message) => {
    if (!errorBox) {
        return;
    }

    errorBox.textContent = message;
    errorBox.classList.toggle('hidden', !message);
};

const showPreview = (form, file) => {
    const preview = form.querySelector('[data-photo-preview]');
    const image = form.querySelector('[data-photo-preview-img]');
    const name = form.querySelector('[data-photo-name]');
    const error = form.querySelector('[data-photo-error]');

    if (error) {
        error.classList.add('hidden');
        error.textContent = '';
    }

    if (!preview || !image || !file) {
        return;
    }

    const url = URL.createObjectURL(file);
    image.src = url;
    image.onload = () => URL.revokeObjectURL(url);
    name.textContent = `${file.name} · ${(file.size / 1024).toFixed(0)} KB`;
    preview.classList.remove('hidden');
};

/**
 * Perkecil gambar agar upload lebih cepat di jaringan seluler.
 */
const compressImage = (file, maxSize = 1280, quality = 0.82) =>
    new Promise((resolve) => {
        if (!file.type.startsWith('image/')) {
            resolve(file);
            return;
        }

        const image = new Image();
        const url = URL.createObjectURL(file);

        image.onload = () => {
            const scale = Math.min(1, maxSize / Math.max(image.width, image.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(image.width * scale);
            canvas.height = Math.round(image.height * scale);
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(
                (blob) => {
                    URL.revokeObjectURL(url);

                    if (!blob) {
                        resolve(file);
                        return;
                    }

                    resolve(new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
                },
                'image/jpeg',
                quality
            );
        };

        image.onerror = () => {
            URL.revokeObjectURL(url);
            resolve(file);
        };

        image.src = url;
    });

const assignFile = (input, file) => {
    if (!input || !file) {
        return false;
    }

    try {
        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;

        return true;
    } catch (error) {
        return false;
    }
};

const stopCamera = () => {
    if (stream) {
        stream.getTracks().forEach((track) => track.stop());
        stream = null;
    }

    if (video) {
        video.srcObject = null;
    }
};

const closeDialog = () => {
    stopCamera();
    setError('');

    if (dialog?.open) {
        dialog.close();
    }
};

const openCamera = async (form) => {
    activeForm = form;
    activeInput = form.querySelector('[data-photo-input]');

    if (!dialog || !video) {
        activeInput?.click();
        return;
    }

    setError('');
    dialog.showModal();

    if (!navigator.mediaDevices?.getUserMedia) {
        setError('Kamera tidak didukung browser ini. Gunakan Chrome atau Safari versi terbaru.');
        return;
    }

    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 1280 } },
            audio: false,
        });

        video.srcObject = stream;
        await video.play().catch(() => {});
    } catch (error) {
        setError('Tidak dapat membuka kamera. Pastikan halaman dibuka lewat HTTPS dan izin kamera sudah diizinkan.');
    }
};

document.querySelectorAll('[data-attendance-form], [data-photo-form]').forEach((form) => {
    const input = form.querySelector('[data-photo-input]');
    const openButton = form.querySelector('[data-camera-open]');

    openButton?.addEventListener('click', () => openCamera(form));

    input?.addEventListener('change', async () => {
        const file = input.files?.[0];

        if (!file) {
            return;
        }

        const compressed = await compressImage(file);
        assignFile(input, compressed);
        showPreview(form, compressed);
    });

    form.addEventListener('submit', (event) => {
        if (!input?.files?.length) {
            event.preventDefault();
            const error = form.querySelector('[data-photo-error]');

            if (error) {
                error.textContent = 'Silakan ambil foto terlebih dahulu.';
                error.classList.remove('hidden');
            }
        }
    });
});

/*
 * Gerbang absen pulang
 * --------------------
 * Tombol "Kirim Absen Pulang" nonaktif sampai jam kerja normal (default 8 jam)
 * terlewati sejak absen masuk, lalu aktif otomatis tanpa perlu memuat ulang.
 */
const formatRemaining = (milliseconds) => {
    const totalMinutes = Math.max(0, Math.ceil(milliseconds / 60000));
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    if (hours === 0) {
        return `${minutes} menit`;
    }

    return minutes === 0 ? `${hours} jam` : `${hours} jam ${minutes} menit`;
};

const formatTime = (date) =>
    date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false });

const bootCheckoutGate = (form) => {
    const button = form.querySelector('[data-checkout-submit]');
    const status = form.querySelector('[data-checkout-status]');
    const availableAt = new Date(form.dataset.availableAt || '');
    const windowEnd = form.dataset.windowEnd ? new Date(form.dataset.windowEnd) : null;

    if (!button || Number.isNaN(availableAt.getTime())) {
        return;
    }

    const readyMessage = form.dataset.readyMessage || 'Absen pulang sudah bisa dilakukan.';
    let timer = null;

    const stop = () => {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const sync = () => {
        const now = Date.now();

        if (windowEnd && !Number.isNaN(windowEnd.getTime()) && now > windowEnd.getTime()) {
            button.disabled = true;

            if (status) {
                status.textContent = `Jam absen pulang sudah berakhir (${formatTime(windowEnd)}).`;
            }

            stop();
            return;
        }

        const remaining = availableAt.getTime() - now;

        if (remaining > 0) {
            button.disabled = true;

            if (status) {
                status.textContent = `Tombol aktif pukul ${formatTime(availableAt)} (${formatRemaining(remaining)} lagi).`;
            }

            return;
        }

        button.disabled = false;

        if (status) {
            status.textContent = readyMessage;
        }

        stop();
    };

    form.addEventListener('submit', (event) => {
        if (button.disabled) {
            event.preventDefault();
            event.stopImmediatePropagation();

            if (status) {
                status.textContent = `Absen pulang baru bisa dilakukan pukul ${formatTime(availableAt)}.`;
            }
        }
    }, true);

    sync();

    if (button.disabled) {
        timer = window.setInterval(sync, 1000);
    }
};

document.querySelectorAll('[data-checkout-gate]').forEach(bootCheckoutGate);

captureButton?.addEventListener('click', async () => {
    if (!video || !activeForm || !activeInput) {
        return;
    }

    if (!video.videoWidth) {
        setError('Kamera belum siap. Tunggu sebentar lalu coba lagi.');
        return;
    }

    const canvas = document.createElement('canvas');
    const scale = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight));
    canvas.width = Math.round(video.videoWidth * scale);
    canvas.height = Math.round(video.videoHeight * scale);
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

    if (!blob) {
        setError('Gagal mengambil foto. Coba lagi.');
        return;
    }

    const file = new File([blob], `absen-${Date.now()}.jpg`, { type: 'image/jpeg' });
    assignFile(activeInput, file);
    showPreview(activeForm, file);
    closeDialog();
});

dialog?.querySelectorAll('[data-camera-close]').forEach((button) => {
    button.addEventListener('click', closeDialog);
});

dialog?.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeDialog();
});

dialog?.addEventListener('close', stopCamera);
