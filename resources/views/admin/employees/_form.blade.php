@php
    $isEdit = isset($employee);
    $action = $isEdit ? route('admin.pegawai.update', $employee) : route('admin.pegawai.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card card-soft-violet card-body">
        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Informasi pegawai</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400">Data ini dipakai pegawai untuk masuk ke aplikasi.</p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="label">Nama lengkap <span class="text-rose-500">*</span></label>
                <input id="name" name="name" type="text" class="input" value="{{ old('name', $employee->name ?? '') }}" required>
            </div>
            <div>
                <label for="email" class="label">Email <span class="text-rose-500">*</span></label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email', $employee->email ?? '') }}" required>
            </div>
            <div>
                <label for="employee_code" class="label">Kode pegawai</label>
                <input id="employee_code" name="employee_code" type="text" class="input" value="{{ old('employee_code', $employee->employee_code ?? '') }}" placeholder="PGW-004">
            </div>
            <div>
                <label for="phone" class="label">Nomor telepon</label>
                <input id="phone" name="phone" type="text" class="input" value="{{ old('phone', $employee->phone ?? '') }}" placeholder="08xxxxxxxxxx">
            </div>
            <div>
                <label for="position" class="label">Jabatan</label>
                <input id="position" name="position" type="text" class="input" value="{{ old('position', $employee->position ?? '') }}" placeholder="Staff Operasional">
            </div>
            <div>
                <label for="joined_at" class="label">Tanggal masuk</label>
                <input id="joined_at" name="joined_at" type="date" class="input" value="{{ old('joined_at', isset($employee->joined_at) ? $employee->joined_at->toDateString() : '') }}">
            </div>
        </div>
    </div>

    <div class="card card-soft-rose card-body">
        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Akun &amp; status</h3>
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

        <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
            <x-icon name="eye" class="size-3.5" />
            Klik ikon mata untuk menampilkan atau menyembunyikan password yang Anda ketik.
        </p>

        <label class="mt-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-white to-teal-50 p-3 text-sm text-slate-700 shadow-sm shadow-emerald-500/10 transition hover:border-emerald-300 dark:border-emerald-500/30 dark:from-slate-900 dark:via-emerald-500/10 dark:to-slate-900 dark:text-slate-300">
            <input type="checkbox" name="is_active" value="1" class="size-4 rounded border-slate-300 dark:border-slate-700 text-brand-600 dark:text-brand-400 focus:ring-brand-500" @checked(old('is_active', $employee->is_active ?? true))>
            Akun aktif (pegawai dapat login dan absen)
        </label>
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <a href="{{ route('admin.pegawai.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">
            <x-icon name="check" class="size-4" />
            {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Pegawai' }}
        </button>
    </div>
</form>
