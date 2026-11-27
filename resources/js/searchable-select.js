/*
 * Searchable select
 * -----------------
 * Mengubah setiap [data-searchable-select] menjadi dropdown dengan kolom
 * pencarian. Nilai tetap dikirim lewat <input type="hidden" name="...">,
 * sehingga kompatibel dengan form GET (filter) maupun form POST.
 */
const ROOT_SELECTOR = '[data-searchable-select]';

const closeOtherSelects = (except) => {
    document.querySelectorAll(ROOT_SELECTOR).forEach((root) => {
        if (root !== except) {
            root.dispatchEvent(new CustomEvent('ss:close'));
        }
    });
};

const initSearchableSelect = (root) => {
    if (root.dataset.ssReady === '1') {
        return;
    }

    root.dataset.ssReady = '1';

    const trigger = root.querySelector('[data-ss-trigger]');
    const panel = root.querySelector('[data-ss-panel]');
    const search = root.querySelector('[data-ss-search]');
    const input = root.querySelector('[data-ss-input]');
    const label = root.querySelector('[data-ss-label]');
    const empty = root.querySelector('[data-ss-empty]');
    const options = Array.from(root.querySelectorAll('[data-ss-option]'));
    const placeholder = root.dataset.placeholder || 'Pilih opsi...';

    if (!trigger || !panel || !search || !input || !label) {
        return;
    }

    let activeIndex = -1;

    const visibleOptions = () => options.filter((option) => !option.classList.contains('hidden'));

    const syncLabel = () => {
        const current = options.find((option) => option.dataset.value === input.value);

        label.textContent = current ? current.dataset.label : placeholder;
        label.classList.toggle('text-slate-400', !current);
        label.classList.toggle('text-slate-900', Boolean(current));

        options.forEach((option) => {
            const isSelected = option.dataset.value === input.value;
            const check = option.querySelector('[data-ss-check]');

            option.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            option.classList.toggle('bg-brand-50/70', isSelected);
            option.classList.toggle('font-semibold', isSelected);
            option.classList.toggle('text-brand-800', isSelected);

            if (check) {
                check.classList.toggle('hidden', !isSelected);
            }
        });
    };

    const clearHighlight = () => {
        options.forEach((option) => option.classList.remove('bg-slate-100'));
    };

    const highlight = (index) => {
        const list = visibleOptions();

        clearHighlight();
        activeIndex = index;

        const target = list[index];

        if (target) {
            target.classList.add('bg-slate-100');
            target.scrollIntoView({ block: 'nearest' });
        }
    };

    const filter = () => {
        const term = (search.value || '').trim().toLowerCase();
        let matches = 0;

        options.forEach((option) => {
            const haystack = `${option.dataset.label || ''} ${option.dataset.hint || ''}`.toLowerCase();
            const isMatch = term === '' || haystack.includes(term);

            option.classList.toggle('hidden', !isMatch);

            if (isMatch) {
                matches += 1;
            }
        });

        if (empty) {
            empty.classList.toggle('hidden', matches > 0);
        }

        activeIndex = -1;
        clearHighlight();
    };

    const close = () => {
        panel.classList.add('hidden');
        trigger.setAttribute('aria-expanded', 'false');
        root.dataset.open = '0';
        activeIndex = -1;
        clearHighlight();
    };

    const open = () => {
        closeOtherSelects(root);
        panel.classList.remove('hidden');
        trigger.setAttribute('aria-expanded', 'true');
        root.dataset.open = '1';
        search.value = '';
        filter();

        const current = options.find((option) => option.dataset.value === input.value);

        if (current) {
            current.scrollIntoView({ block: 'nearest' });
        }

        window.setTimeout(() => search.focus(), 20);
    };

    const choose = (option) => {
        if (!option) {
            return;
        }

        input.value = option.dataset.value;
        syncLabel();
        close();
        input.dispatchEvent(new Event('change', { bubbles: true }));

        if (root.dataset.autoSubmit === '1') {
            const form = root.closest('form');

            if (form) {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
        }
    };

    trigger.addEventListener('click', () => {
        if (root.dataset.open === '1') {
            close();
        } else {
            open();
        }
    });

    trigger.addEventListener('keydown', (event) => {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
            event.preventDefault();
            open();
        }
    });

    search.addEventListener('input', filter);

    search.addEventListener('keydown', (event) => {
        const list = visibleOptions();

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            highlight(activeIndex + 1 >= list.length ? 0 : activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(activeIndex - 1 < 0 ? list.length - 1 : activeIndex - 1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            choose(list[activeIndex] || list[0]);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
            trigger.focus();
        }
    });

    options.forEach((option) => {
        option.addEventListener('click', () => choose(option));
    });

    root.addEventListener('ss:close', close);

    syncLabel();
};


const bootSearchableSelects = () => {
    document.querySelectorAll(ROOT_SELECTOR).forEach(initSearchableSelect);
};

bootSearchableSelects();

document.addEventListener('click', (event) => {
    document.querySelectorAll(`${ROOT_SELECTOR}[data-open="1"]`).forEach((root) => {
        if (!root.contains(event.target)) {
            root.dispatchEvent(new CustomEvent('ss:close'));
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll(`${ROOT_SELECTOR}[data-open="1"]`).forEach((root) => {
        root.dispatchEvent(new CustomEvent('ss:close'));
    });
});
