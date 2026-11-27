/*
 * Password toggle
 * ---------------
 * Tombol mata pada input password untuk menampilkan / menyembunyikan isi.
 */
const initPasswordToggle = (button) => {
    if (button.dataset.passwordReady === '1') {
        return;
    }

    button.dataset.passwordReady = '1';

    const targetId = button.dataset.target;
    const input = targetId
        ? document.getElementById(targetId)
        : button.closest('.relative')?.querySelector('[data-password-input]');

    if (!input) {
        return;
    }

    const showIcon = button.querySelector('[data-icon="show"]');
    const hideIcon = button.querySelector('[data-icon="hide"]');

    const sync = (visible) => {
        input.type = visible ? 'text' : 'password';

        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
        button.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
        button.setAttribute('title', visible ? 'Sembunyikan password' : 'Tampilkan password');

        showIcon?.classList.toggle('hidden', visible);
        hideIcon?.classList.toggle('hidden', !visible);
    };

    button.addEventListener('click', () => sync(input.type === 'password'));

    input.form?.addEventListener('reset', () => sync(false));

    // Kembalikan ke kondisi tersembunyi saat halaman dipulihkan dari bfcache.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            sync(false);
        }
    });
};

const bootPasswordToggles = () => {
    document.querySelectorAll('[data-password-toggle]').forEach(initPasswordToggle);
};

bootPasswordToggles();
