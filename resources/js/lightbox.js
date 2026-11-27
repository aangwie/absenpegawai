/*
 * Lightbox foto absensi
 * ---------------------
 * Menampilkan foto hasil upload absensi pada overlay/popup tanpa membuka tab
 * baru. Semua elemen dengan atribut `data-lightbox` otomatis ditangani,
 * termasuk foto yang dirender ulang setelah navigasi tabel.
 */
const LIGHTBOX_TRIGGER = '[data-lightbox]';

const bootLightbox = () => {
    const dialog = document.querySelector('[data-photo-lightbox]');

    if (!dialog) {
        return;
    }

    const image = dialog.querySelector('[data-lightbox-image]');
    const caption = dialog.querySelector('[data-lightbox-caption]');
    const counter = dialog.querySelector('[data-lightbox-counter]');
    const prevButton = dialog.querySelector('[data-lightbox-prev]');
    const nextButton = dialog.querySelector('[data-lightbox-next]');

    if (!image) {
        return;
    }

    let group = [];
    let index = 0;

    const resolveSource = (trigger) => trigger.getAttribute('data-lightbox') || trigger.getAttribute('href') || '';

    const resolveCaption = (trigger) =>
        trigger.getAttribute('data-lightbox-caption') || trigger.getAttribute('data-caption') || trigger.getAttribute('title') || 'Foto absensi';

    const escapeAttribute = (value) =>
        typeof CSS !== 'undefined' && typeof CSS.escape === 'function'
            ? CSS.escape(value)
            : String(value).replace(/["\\]/g, '\\$&');

    const render = () => {
        const trigger = group[index];

        if (!trigger) {
            return;
        }

        image.src = resolveSource(trigger);
        image.alt = resolveCaption(trigger);

        if (caption) {
            caption.textContent = resolveCaption(trigger);
        }

        const multiple = group.length > 1;

        if (prevButton) {
            prevButton.disabled = !multiple;
        }

        if (nextButton) {
            nextButton.disabled = !multiple;
        }

        if (counter) {
            counter.textContent = multiple ? `${index + 1}/${group.length}` : '';
            counter.classList.toggle('hidden', !multiple);
        }
    };

    const step = (direction) => {
        if (group.length < 2) {
            return;
        }

        index = (index + direction + group.length) % group.length;
        render();
    };

    const open = (trigger) => {
        const groupName = trigger.getAttribute('data-lightbox-group');
        const selector = groupName
            ? `[data-lightbox][data-lightbox-group="${escapeAttribute(groupName)}"]`
            : LIGHTBOX_TRIGGER;

        group = Array.from(document.querySelectorAll(selector)).filter((element) => resolveSource(element) !== '');
        index = Math.max(0, group.indexOf(trigger));

        if (group.length === 0) {
            group = [trigger];
            index = 0;
        }

        render();

        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                dialog.showModal();
            }

            return;
        }

        // Fallback untuk browser tanpa dukungan <dialog>.
        dialog.setAttribute('open', '');
    };

    const close = () => {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();

            return;
        }

        dialog.removeAttribute('open');
    };

    // Delegasi klik: menangani foto yang dimuat ulang / ditambahkan dinamis.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest(LIGHTBOX_TRIGGER);

        if (!trigger || trigger.closest('[data-photo-lightbox]')) {
            return;
        }

        const source = resolveSource(trigger);

        if (!source) {
            return;
        }

        event.preventDefault();
        open(trigger);
    });

    prevButton?.addEventListener('click', () => step(-1));
    nextButton?.addEventListener('click', () => step(1));

    dialog.querySelectorAll('[data-lightbox-close]').forEach((button) => {
        button.addEventListener('click', close);
    });

    // Klik area gelap (di luar kartu foto) menutup lightbox.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });

    dialog.addEventListener('close', () => {
        image.removeAttribute('src');
        group = [];
        index = 0;
    });

    document.addEventListener('keydown', (event) => {
        if (!dialog.open) {
            return;
        }

        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            step(-1);
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            step(1);
        }
    });
};

bootLightbox();
