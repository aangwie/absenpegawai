/*
 * Modal dan DataTables ringan untuk dashboard.
 * -------------------------------------------
 * - `[data-modal-open="id"]` membuka elemen `[data-modal]#id`.
 * - `[data-datatable]` memberi pencarian, pengurutan, dan paginasi pada
 *   tabel `[data-datatable-table]` tanpa pustaka eksternal.
 */

const openModals = () => document.querySelectorAll('[data-modal]:not(.hidden)');

const syncBodyScrollLock = () => {
    document.body.classList.toggle('overflow-hidden', openModals().length > 0);
};

const openModal = (id) => {
    const modal = document.getElementById(id);

    if (!modal) {
        return;
    }

    modal.classList.remove('hidden');
    syncBodyScrollLock();

    const focusTarget = modal.querySelector('[data-datatable-search], [data-modal-close]');

    if (focusTarget) {
        window.setTimeout(() => focusTarget.focus(), 40);
    }
};

const closeModal = (modal) => {
    if (!modal) {
        return;
    }

    modal.classList.add('hidden');
    syncBodyScrollLock();
};

const bootModals = () => {
    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => openModal(button.dataset.modalOpen));
    });

    document.querySelectorAll('[data-modal]').forEach((modal) => {
        modal.querySelectorAll('[data-modal-close]').forEach((trigger) => {
            trigger.addEventListener('click', () => closeModal(modal));
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const active = [...openModals()].pop();

        if (active) {
            closeModal(active);
        }
    });
};

const normalize = (value) =>
    String(value || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/\s+/g, ' ')
        .trim();

const compareValues = (left, right) => {
    const leftNumber = Number(left);
    const rightNumber = Number(right);

    if (
        left !== '' &&
        right !== '' &&
        !Number.isNaN(leftNumber) &&
        !Number.isNaN(rightNumber)
    ) {
        return leftNumber - rightNumber;
    }

    return left.localeCompare(right, 'id', { numeric: true, sensitivity: 'base' });
};

const bootDataTable = (root) => {
    const table = root.querySelector('[data-datatable-table]');
    const tbody = table?.querySelector('tbody');

    if (!table || !tbody) {
        return;
    }

    const rows = Array.from(tbody.querySelectorAll('[data-datatable-row]'));
    const searchInput = root.querySelector('[data-datatable-search]');
    const pageSizeSelect = root.querySelector('[data-datatable-page-size]');
    const info = root.querySelector('[data-datatable-info]');
    const empty = root.querySelector('[data-datatable-empty]');
    const prev = root.querySelector('[data-datatable-prev]');
    const next = root.querySelector('[data-datatable-next]');
    const pageLabel = root.querySelector('[data-datatable-page]');
    const sortButtons = Array.from(root.querySelectorAll('[data-datatable-sort]'));

    const state = {
        query: '',
        page: 1,
        pageSize: Number.parseInt(root.dataset.pageSize || pageSizeSelect?.value || '10', 10) || 10,
        sortIndex: null,
        sortDirection: 'asc',
    };

    if (pageSizeSelect) {
        pageSizeSelect.value = String(state.pageSize);
    }

    const cellSortValue = (row, index) => {
        const cell = row.cells[index];

        if (!cell) {
            return '';
        }

        return normalize(cell.dataset.sortValue ?? cell.textContent);
    };

    const filteredRows = () => {
        if (state.query === '') {
            return [...rows];
        }

        return rows.filter((row) => normalize(row.textContent).includes(state.query));
    };

    const sortedRows = (list) => {
        if (state.sortIndex === null) {
            return list;
        }

        return [...list].sort((left, right) => {
            const result = compareValues(
                cellSortValue(left, state.sortIndex),
                cellSortValue(right, state.sortIndex),
            );

            return state.sortDirection === 'asc' ? result : -result;
        });
    };

    const render = () => {
        const ordered = sortedRows(filteredRows());
        const total = ordered.length;
        const totalPages = Math.max(1, Math.ceil(total / state.pageSize));

        state.page = Math.min(Math.max(1, state.page), totalPages);

        const start = (state.page - 1) * state.pageSize;
        const visibleRows = new Set(ordered.slice(start, start + state.pageSize));

        // Urutan DOM disamakan dengan hasil pengurutan agar konsisten.
        ordered.forEach((row) => tbody.appendChild(row));

        rows.forEach((row) => {
            row.classList.toggle('hidden', !visibleRows.has(row));
        });

        table.classList.toggle('hidden', total === 0);

        if (empty) {
            empty.classList.toggle('hidden', total > 0);
        }

        if (info) {
            info.textContent = total === 0
                ? 'Tidak ada data yang cocok.'
                : `Menampilkan ${start + 1}–${Math.min(start + state.pageSize, total)} dari ${total} pengajuan`;
        }

        if (pageLabel) {
            pageLabel.textContent = `${state.page} / ${totalPages}`;
        }

        if (prev) {
            prev.disabled = state.page <= 1;
        }

        if (next) {
            next.disabled = state.page >= totalPages;
        }

        sortButtons.forEach((button) => {
            const index = Number.parseInt(button.dataset.datatableSort || '', 10);
            const header = button.closest('th');
            const indicator = button.querySelector('[data-sort-indicator]');
            const active = state.sortIndex === index;

            if (indicator) {
                indicator.textContent = active
                    ? (state.sortDirection === 'asc' ? '↑' : '↓')
                    : '↕';
            }

            if (header) {
                header.setAttribute(
                    'aria-sort',
                    active ? (state.sortDirection === 'asc' ? 'ascending' : 'descending') : 'none',
                );
            }
        });
    };

    searchInput?.addEventListener('input', () => {
        state.query = normalize(searchInput.value);
        state.page = 1;
        render();
    });

    pageSizeSelect?.addEventListener('change', () => {
        state.pageSize = Number.parseInt(pageSizeSelect.value, 10) || 10;
        state.page = 1;
        render();
    });

    prev?.addEventListener('click', () => {
        state.page -= 1;
        render();
    });

    next?.addEventListener('click', () => {
        state.page += 1;
        render();
    });

    sortButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const index = Number.parseInt(button.datatableSort || '', 10);

            if (state.sortIndex === index) {
                state.sortDirection = state.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                state.sortIndex = index;
                state.sortDirection = 'asc';
            }

            state.page = 1;
            render();
        });
    });

    render();
};

const bootDashboard = () => {
    bootModals();
    document.querySelectorAll('[data-datatable]').forEach(bootDataTable);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootDashboard);
} else {
    bootDashboard();
}
