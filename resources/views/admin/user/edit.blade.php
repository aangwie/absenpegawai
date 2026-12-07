@extends('layouts.app')

@section('title', 'User')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Akun user</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ganti username (nama &amp; email login) dan password akun admin yang sedang Anda pakai.</p>
        </div>
        <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">
            <x-icon name="shield-check" class="size-3.5" />
            Hanya admin
        </span>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card card-soft-indigo card-body">
            <div class="flex items-start gap-3">
                <span class="stat-icon bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400"><x-icon name="user" /></span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Username</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Nama tampilan dan email yang dipakai untuk masuk ke aplikasi.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.user.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="label">Nama admin <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" type="text" class="input" value="{{ old('name', $user->name) }}" required>
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="label">Email (username login) <span class="text-rose-500">*</span></label>
                    <input id="email" name="email" type="email" class="input" value="{{ old('email', $user->email) }}" required>
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Setelah email diganti, gunakan email baru pada halaman login. Data absensi, lembur, dan gaji yang sudah tercatat tetap aman.
                </p>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">
                        <x-icon name="check" class="size-4" />
                        Simpan Username
                    </button>
                </div>
            </form>
        </div>

        <div class="card card-soft-rose card-body">
            <div class="flex items-start gap-3">
                <span class="stat-icon bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400"><x-icon name="key" /></span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Password</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Masukkan password saat ini untuk memastikan perubahan dilakukan oleh pemilik akun.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.user.password') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <x-password-input
                    name="current_password"
                    id="current_password"
                    label="Password saat ini"
                    autocomplete="current-password"
                    placeholder="Password yang sedang dipakai"
                />

                <x-password-input
                    name="password"
                    id="password"
                    label="Password baru"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    hint="Password baru minimal 8 karakter dan berbeda dari password lama."
                />

                <x-password-input
                    name="password_confirmation"
                    id="password_confirmation"
                    label="Konfirmasi password baru"
                    autocomplete="new-password"
                    placeholder="Ulangi password baru"
                />

                <p class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                    <x-icon name="eye" class="size-3.5" />
                    Klik ikon mata untuk menampilkan atau menyembunyikan password yang Anda ketik.
                </p>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">
                        <x-icon name="key" class="size-4" />
                        Ganti Password
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
