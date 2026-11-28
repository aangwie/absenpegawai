@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="card card-body auth-card ring-1 ring-white/60 dark:ring-slate-800">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Masuk ke akun</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Gunakan email dan password yang diberikan admin.</p>

        <div class="mt-5 space-y-4">
            @include('layouts.partials.flash')
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" data-login-form>
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input" placeholder="nama@perusahaan.com">
            </div>

            <x-password-input name="password" label="Password" autocomplete="current-password" />

            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
                    <input
                        id="remember"
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="size-4 rounded border-slate-300 dark:border-slate-700 text-brand-600 dark:text-brand-400 focus:ring-brand-500"
                        @checked(old('remember'))
                    >
                    Ingat saya di perangkat ini
                </label>
                <span class="text-xs text-slate-400 dark:text-slate-500">Tetap masuk meski browser ditutup</span>
            </div>

            <button type="submit" class="btn-primary w-full">
                <x-icon name="logout" class="size-4 rotate-180" />
                Masuk
            </button>
        </form>
    </div>

    <div class="mt-4 rounded-2xl border border-dashed border-slate-300/80 bg-white/70 p-4 text-xs text-slate-500 backdrop-blur dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-400">
        <p class="font-semibold text-slate-700 dark:text-slate-300">Akun demo</p>
        <div class="mt-1 grid gap-1 sm:grid-cols-2">
            <p>Admin: <span class="font-mono text-slate-700 dark:text-slate-300">admin@absen.test</span></p>
            <p>Pegawai: <span class="font-mono text-slate-700 dark:text-slate-300">budi@absen.test</span></p>
        </div>
        <p class="mt-1">Password semua akun: <span class="font-mono text-slate-700 dark:text-slate-300">password</span></p>
    </div>
@endsection
