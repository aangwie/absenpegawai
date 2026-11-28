/*
 * Mode terang / gelap.
 * -------------------
 * Pilihan disimpan di localStorage (`absen.theme`), dengan opsi mengikuti
 * preferensi sistem. Kelas `.dark` pada <html> mengaktifkan varian dark:
 * Tailwind. Skrip kecil di <head> sudah menerapkan tema sebelum render agar
 * tidak ada kedipan putih.
 */
const THEME_KEY = 'absen.theme';
const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

const storedTheme = () => {
    try {
        const value = localStorage.getItem(THEME_KEY);

        return ['light', 'dark', 'system'].includes(value) ? value : 'system';
    } catch (error) {
        return 'system';
    }
};

const resolveTheme = (mode) => (mode === 'system' ? (media.matches ? 'dark' : 'light') : mode);

const syncToggles = (effective) => {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const dark = effective === 'dark';

        button.setAttribute('aria-pressed', dark ? 'true' : 'false');
        button.setAttribute('aria-label', dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        button.setAttribute('title', dark ? 'Mode terang' : 'Mode gelap');
        button.querySelector('[data-theme-icon="sun"]')?.classList.toggle('hidden', dark);
        button.querySelector('[data-theme-icon="moon"]')?.classList.toggle('hidden', !dark);
    });
};

const applyTheme = (mode, persist = true) => {
    const effective = resolveTheme(mode);

    root.classList.toggle('dark', effective === 'dark');
    root.dataset.theme = effective;
    root.style.colorScheme = effective;

    const meta = document.querySelector('meta[name="theme-color"]');

    if (meta) {
        meta.setAttribute('content', effective === 'dark' ? '#020617' : '#4f46e5');
    }

    syncToggles(effective);

    if (persist) {
        try {
            localStorage.setItem(THEME_KEY, mode);
        } catch (error) {
            // localStorage bisa diblokir pada mode privat.
        }
    }
};

applyTheme(storedTheme(), false);

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        applyTheme(root.classList.contains('dark') ? 'light' : 'dark');
    });
});

media.addEventListener('change', () => {
    if (storedTheme() === 'system') {
        applyTheme('system', false);
    }
});
