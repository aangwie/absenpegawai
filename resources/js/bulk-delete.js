import Swal from 'sweetalert2';
import '../css/sweetalert.css';

/*
 * Pilih banyak baris tabel + hapus massal (bulk delete).
 * -----------------------------------------------------
 * Menangani elemen [data-bulk-table]; setiap tabel memiliki checkbox baris
 * ([data-bulk-checkbox]) dan checkbox "pilih semua" ([data-bulk-all]).
 * Konfirmasi penghapusan memakai SweetAlert2 sebelum form dikirim.
 */
const parseMessage = (value, count) => (value || '').replace(/:count/g, String(count));

const bootBulkTable = (root) => {
    const form = root.querySelector('[data-bulk-form]');

    if (!form) {
        return;
    }

    const checkboxes = Array.from(root.querySelectorAll('[data-bulk-checkbox]'));
    const selectAll = root.querySelector('[data-bulk-all]');
    const bar = root.querySelector('[data-bulk-bar]');
    const counter = root.querySelector('[data-bulk-count]');
    const clearButton = root.querySelector('[data-bulk-clear]');
    const deleteButton = root.querySelector('[data-bulk-delete]');
    const deleteLabel = root.querySelector('[data-bulk-delete-label]');

    const selected = () => checkboxes.filter((checkbox) => checkbox.checked);

    const sync = () => {
        const total = selected().length;
        const allChecked = checkboxes.length > 0 && total === checkboxes.length;

        if (selectAll) {
            selectAll.checked = allChecked;
            selectAll.indeterminate = total > 0 && !allChecked;
            selectAll.disabled = checkboxes.length === 0;
        }

        if (bar) {
            bar.classList.toggle('hidden', total === 0);
        }

        if (counter) {
            counter.textContent = parseMessage(root.dataset.selectedLabel, total);
        }

        if (deleteButton) {
            deleteButton.disabled = total === 0;
        }

        if (deleteLabel) {
            deleteLabel.textContent = parseMessage(root.dataset.deleteLabel, total);
        }

        checkboxes.forEach((checkbox) => {
            const row = checkbox.closest('tr');
            row?.classList.toggle('bg-brand-50/60', checkbox.checked);
            row?.classList.toggle('dark:bg-brand-500/10', checkbox.checked);
        });
    };

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            checkboxes.forEach((checkbox) => {
                checkbox.checked = selectAll.checked;
            });

            sync();
        });
    }

    checkboxes.forEach((checkbox) => checkbox.addEventListener('change', sync));

    clearButton?.addEventListener('click', () => {
        checkboxes.forEach((checkbox) => {
            checkbox.checked = false;
        });

        sync();
    });

    form.addEventListener('submit', async (event) => {
        const total = selected().length;

        if (total === 0) {
            event.preventDefault();
            return;
        }

        event.preventDefault();

        if (typeof Swal === 'undefined') {
            if (window.confirm(parseMessage(root.dataset.confirmText, total))) {
                form.submit();
            }

            return;
        }

        const dark = document.documentElement.classList.contains('dark');

        const result = await Swal.fire({
            title: root.dataset.confirmTitle || 'Hapus catatan terpilih?',
            text: parseMessage(root.dataset.confirmText, total),
            icon: 'warning',
            iconColor: '#e11d48',
            showCancelButton: true,
            confirmButtonText: parseMessage(root.dataset.confirmButton, total),
            cancelButtonText: 'Batal',
            confirmButtonColor: '#e11d48',
            cancelButtonColor: dark ? '#475569' : '#64748b',
            reverseButtons: true,
            focusCancel: true,
            background: dark ? '#0f172a' : '#ffffff',
            color: dark ? '#e2e8f0' : '#0f172a',
        });

        if (result.isConfirmed) {
            form.submit();
        }
    });

    sync();
};

document.querySelectorAll('[data-bulk-table]').forEach(bootBulkTable);
