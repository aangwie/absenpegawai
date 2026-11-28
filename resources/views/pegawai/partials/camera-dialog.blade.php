@php
    $cameraTitle = $cameraTitle ?? 'Ambil Foto';
    $cameraHint = $cameraHint ?? 'Posisikan wajah di tengah kamera.';
@endphp

<dialog id="camera-dialog" class="m-auto max-h-[92dvh] w-[calc(100%-1.5rem)] max-w-md rounded-3xl border-0 bg-white dark:bg-slate-900 p-0 shadow-2xl backdrop:bg-slate-900/60 sm:w-[calc(100%-2rem)]">
    <div class="max-h-[92dvh] overflow-y-auto p-4 sm:p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $cameraTitle }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $cameraHint }}</p>
            </div>
            <button type="button" class="btn-ghost p-2" data-camera-close aria-label="Tutup kamera">
                <x-icon name="x-mark" class="size-5" />
            </button>
        </div>

        <div class="relative mt-4 aspect-[3/4] max-h-[55dvh] overflow-hidden rounded-2xl bg-slate-900">
            <video class="h-full w-full object-cover" autoplay playsinline muted data-camera-video></video>
            <p class="absolute inset-x-4 top-1/2 hidden -translate-y-1/2 rounded-xl bg-rose-600/95 p-3 text-center text-sm text-white" data-camera-error></p>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-2">
            <button type="button" class="btn-primary" data-camera-capture>
                <x-icon name="camera" class="size-4" />
                Ambil Foto
            </button>
            <button type="button" class="btn-secondary" data-camera-close>Batal</button>
        </div>
    </div>
</dialog>
