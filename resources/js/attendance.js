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
        setError('Kamera tidak didukung browser ini. Gunakan tombol "Pilih Galeri".');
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
        setError('Tidak dapat membuka kamera. Izinkan akses kamera atau gunakan tombol "Pilih Galeri".');
    }
};

document.querySelectorAll('[data-attendance-form]').forEach((form) => {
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
                error.textContent = 'Silakan ambil atau pilih foto terlebih dahulu.';
                error.classList.remove('hidden');
            }
        }
    });
});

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
