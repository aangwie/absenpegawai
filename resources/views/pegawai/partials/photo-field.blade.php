@php
    // Tombol galeri sengaja tidak disediakan: bukti foto wajib diambil
    // langsung dari kamera agar tidak bisa memakai file dari penyimpanan.
    $photoLabel = $photoLabel ?? 'Foto selfie wajib dilampirkan';
    $photoHint = $photoHint ?? 'Gunakan kamera HP untuk mengambil foto. Foto otomatis diperkecil sebelum dikirim.';
    $photoName = $photoName ?? 'photo';
@endphp

<div class="rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/50 p-4 text-center sm:p-5" data-photo-field>
    <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-brand-700 dark:text-brand-300">
        <x-icon name="camera" class="size-7" />
    </div>
    <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $photoLabel }}</p>
    <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $photoHint }}</p>

    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-center">
        <button type="button" class="btn-primary w-full sm:w-auto" data-camera-open>
            <x-icon name="camera" class="size-4" />
            Buka Kamera
        </button>
        {{-- Input hanya diisi oleh hasil jepretan kamera, tidak bisa memilih berkas. --}}
        <input type="file" name="{{ $photoName }}" accept="image/*" capture="user" class="hidden" data-photo-input>
    </div>

    <div class="mt-4 hidden" data-photo-preview>
        <img src="" alt="Pratinjau foto" class="mx-auto max-h-56 w-auto rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700" data-photo-preview-img>
        <p class="mt-2 break-all text-xs text-slate-500 dark:text-slate-400" data-photo-name></p>
    </div>

    @error($photoName)
        <p class="mt-2 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
    @enderror

    <p class="mt-2 hidden text-xs font-medium text-rose-600 dark:text-rose-400" data-photo-error></p>
</div>
