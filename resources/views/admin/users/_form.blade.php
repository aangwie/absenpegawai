@php
    $isEdit = isset($user);
    $isSelf = $isEdit && $user->is(auth()->user());
    $action = $isEdit ? route('admin.users.update', $user) : route('admin.users.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card card-soft-violet card-body">
        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Informasi admin</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400">Akun ini memiliki akses penuh ke seluruh menu administrator.</p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="label">Nama lengkap <span class="text-rose-500">*</span></label>
                <input id="name" name="name" type="text" class="input" value="{{ old('name', $user->name ?? '') }}" required>
                @error('name')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="email" class="label">Email <span class="text-rose-500">*</span></label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email', $user->email ?? '') }}" required>
                @error('email')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-4">
            <label for="phone" class="label">Nomor HP (WhatsApp)</label>
            <input id="phone" name="phone" type="tel" class="input" value="{{ old('phone', $user->phone ?? '') }}" placeholder="081234567890" maxlength="30">
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Dipakai untuk menerima tautan reset password. Nomor yang sudah terdaftar pada akun lain tidak dapat dipakai lagi.
            </p>
            @error('phone')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="card card-soft-rose card-body">
        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Keamanan akun</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $isEdit ? 'Kosongkan password jika tidak ingin mengubahnya.' : 'Password minimal 8 karakter.' }}</p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-password-input
                name="password"
                id="password"
                :label="$isEdit ? 'Password baru' : 'Password'"
                :required="! $isEdit"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
            />

            <x-password-input
                name="password_confirmation"
                id="password_confirmation"
                label="Konfirmasi password"
                :required="! $isEdit"
                autocomplete="new-password"
                placeholder="Ulangi password"
            />
        </div>

        @error('password')
            <p class="mt-2 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror

        <label class="mt-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-white to-teal-50 p-3 text-sm text-slate-700 shadow-sm shadow-emerald-500/10 transition hover:border-emerald-300 dark:border-emerald-500/30 dark:from-slate-900 dark:via-emerald-500/10 dark:to-slate-900 dark:text-slate-300">
            <input type="checkbox" name="is_active" value="1" class="size-4 rounded border-slate-300 dark:border-slate-700 text-brand-600 dark:text-brand-400 focus:ring-brand-500" @checked(old('is_active', $user->is_active ?? true))>
            Akun aktif (admin dapat masuk ke panel)
        </label>

        @if ($isSelf)
            <p class="mt-2 flex items-start gap-1.5 text-xs text-amber-700 dark:text-amber-300">
                <x-icon name="warning" class="mt-0.5 size-3.5 shrink-0" />
                Ini akun yang sedang Anda gunakan. Anda tidak dapat menonaktifkan atau menghapusnya.
            </p>
        @endif
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">
            <x-icon name="check" class="size-4" />
            {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Admin' }}
        </button>
    </div>
</form>
