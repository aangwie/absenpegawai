@php
    // Tombol galeri disembunyikan sementara; ubah ke true untuk menampilkannya kembali.
    $showGallery = false;
@endphp

<div class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/80 p-4 text-center sm:p-5" data-photo-field>
    <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-100 text-brand-700">
        <x-icon name="camera" class="size-7" />
    </div>
    <p class="mt-3 text-sm font-semibold text-slate-800">Foto selfie wajib dilampirkan</p>
    <p class="mt-1 text-xs leading-relaxed text-slate-500">Gunakan kamera HP untuk mengambil foto. Foto otomatis diperkecil sebelum dikirim.</p>

    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-center">
        <button type="button" class="btn-primary w-full sm:w-auto" data-camera-open>
            <x-icon name="camera" class="size-4" />
            Buka Kamera
        </button>
        @if ($showGallery)
            <label class="btn-secondary w-full cursor-pointer sm:w-auto">
                <x-icon name="photo" class="size-4" />
                Pilih Galeri
                <input type="file" name="photo" accept="image/*" class="sr-only" data-photo-input>
            </label>
        @else
            {{-- Input tetap ada agar hasil jepretan kamera bisa dikirim ke server. --}}
            <input type="file" name="photo" accept="image/*" class="hidden" data-photo-input>
        @endif
    </div>

    <div class="mt-4 hidden" data-photo-preview>
        <img src="" alt="Pratinjau foto absen" class="mx-auto max-h-56 w-auto rounded-xl object-cover ring-1 ring-slate-200" data-photo-preview-img>
        <p class="mt-2 break-all text-xs text-slate-500" data-photo-name></p>
    </div>

    @error('photo')
        <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror

    <p class="mt-2 hidden text-xs font-medium text-rose-600" data-photo-error></p>
</div>
