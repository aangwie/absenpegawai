<div class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/80 p-5 text-center" data-photo-field>
    <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-100 text-brand-700">
        <x-icon name="camera" class="size-7" />
    </div>
    <p class="mt-3 text-sm font-semibold text-slate-800">Foto selfie wajib dilampirkan</p>
    <p class="mt-1 text-xs text-slate-500">Gunakan kamera HP atau pilih foto dari galeri. Foto otomatis diperkecil sebelum dikirim.</p>

    <div class="mt-4 flex flex-col justify-center gap-2 sm:flex-row">
        <button type="button" class="btn-primary" data-camera-open>
            <x-icon name="camera" class="size-4" />
            Buka Kamera
        </button>
        <label class="btn-secondary cursor-pointer">
            <x-icon name="photo" class="size-4" />
            Pilih Galeri
            <input type="file" name="photo" accept="image/*" class="sr-only" required data-photo-input>
        </label>
    </div>

    <div class="mt-4 hidden" data-photo-preview>
        <img src="" alt="Pratinjau foto absen" class="mx-auto max-h-56 rounded-xl object-cover ring-1 ring-slate-200" data-photo-preview-img>
        <p class="mt-2 text-xs text-slate-500" data-photo-name></p>
    </div>

    @error('photo')
        <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror

    <p class="mt-2 hidden text-xs font-medium text-rose-600" data-photo-error></p>
</div>
