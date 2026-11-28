@props(['label' => 'Pratinjau foto absensi'])

{{--
    Overlay lightbox untuk semua foto absensi.
    Dipasang sekali pada layout agar tersedia untuk semua role (admin & pegawai).
    Pemicu: elemen <a> atau <button> dengan atribut data-lightbox="<url gambar>",
    opsional data-lightbox-caption="..." dan data-lightbox-group="...".
--}}
<dialog
    id="photo-lightbox"
    data-photo-lightbox
    aria-label="{{ $label }}"
    class="m-auto max-h-[92dvh] w-[calc(100%-1rem)] max-w-2xl rounded-3xl border-0 bg-transparent p-0 shadow-none backdrop:bg-slate-950/85 backdrop:backdrop-blur-sm sm:w-[calc(100%-2rem)]"
>
    <div class="relative">
        <button
            type="button"
            data-lightbox-close
            class="absolute right-2 top-2 z-10 flex size-9 items-center justify-center rounded-full bg-slate-900/70 text-white ring-1 ring-white/20 transition hover:bg-slate-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/30"
            aria-label="Tutup pratinjau"
        >
            <x-icon name="x-mark" class="size-5" />
        </button>

        <figure class="overflow-hidden rounded-3xl bg-slate-900 ring-1 ring-white/10">
            <img
                src=""
                alt=""
                data-lightbox-image
                class="mx-auto max-h-[76dvh] w-auto max-w-full bg-slate-950 object-contain"
            >
            <figcaption class="flex items-center justify-between gap-3 border-t border-white/10 px-3 py-2.5 text-xs text-slate-200 sm:px-4">
                <span data-lightbox-caption class="min-w-0 flex-1 truncate">Foto absensi</span>

                <div class="flex shrink-0 items-center gap-1.5">
                    <span data-lightbox-counter class="mr-1 hidden font-mono text-[11px] text-slate-400 dark:text-slate-500 sm:inline"></span>
                    <button
                        type="button"
                        data-lightbox-prev
                        class="flex size-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 disabled:opacity-30"
                        aria-label="Foto sebelumnya"
                    >
                        <x-icon name="arrow-left" class="size-4" />
                    </button>
                    <button
                        type="button"
                        data-lightbox-next
                        class="flex size-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 disabled:opacity-30"
                        aria-label="Foto berikutnya"
                    >
                        <x-icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </figcaption>
        </figure>
    </div>
</dialog>
