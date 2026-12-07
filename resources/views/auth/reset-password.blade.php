@extends('layouts.guest')

@section('title', 'Password Baru')

@section('content')
    <div class="card card-body auth-card ring-1 ring-white/60 dark:ring-slate-800">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Buat password baru</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Tautan ini hanya berlaku sekali. Setelah tersimpan, masuk kembali dengan password baru.</p>

        <div class="mt-5 space-y-4">
            @include('layouts.partials.flash')
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" class="input" readonly>
                @error('email')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <x-password-input
                name="password"
                id="password"
                label="Password baru"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                hint="Password baru minimal 8 karakter."
            />

            <x-password-input
                name="password_confirmation"
                id="password_confirmation"
                label="Konfirmasi password baru"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
            />

            <button type="submit" class="btn-primary w-full">
                <x-icon name="check" class="size-4" />
                Simpan Password Baru
            </button>
        </form>

        <a href="{{ route('login') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
            <x-icon name="arrow-left" class="size-4" />
            Kembali ke halaman masuk
        </a>
    </div>
@endsection
