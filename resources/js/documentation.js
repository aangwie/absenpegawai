/*
 * Dokumentasi
 * -----------
 * Pastikan tab menu yang aktif terlihat di dalam daftar tab (kiri) saat
 * halaman dimuat, tanpa mengubah posisi scroll halaman.
 */
const activeDocTab = document.querySelector('[data-doc-tab][aria-current="page"]');

if (activeDocTab) {
    const tabList = activeDocTab.closest('[data-doc-tabs]');

    if (tabList && tabList.scrollHeight > tabList.clientHeight) {
        const centered = activeDocTab.offsetTop - tabList.offsetTop
            - (tabList.clientHeight - activeDocTab.offsetHeight) / 2;

        tabList.scrollTop = Math.max(0, centered);
    }
}
