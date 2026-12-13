@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
    <div class="card card-body auth-card ring-1 ring-white/60 dark:ring-slate-800">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Lupa password</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Masukkan email atau nomor HP akun Anda. Tautan untuk membuat password baru dikirim ke nomor WhatsApp yang terdaftar.</p>

        <div class="mt-5 space-y-4">
            @include('layouts.partials.flash')
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="identifier" class="label">Email atau nomor HP</label>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" required autofocus autocomplete="username" class="input" placeholder="nama@perusahaan.com atau 081234567890">
                @error('identifier')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary w-full">
                <x-icon name="chat-bubble-left-right" class="size-4" />
                Kirim Tautan ke WhatsApp
            </button>
        </form>

        <p class="mt-4 flex items-start gap-2 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-600 dark:bg-slate-800/50 dark:text-slate-400">
            <x-icon name="warning" class="mt-0.5 size-3.5 shrink-0" />
            Tautan hanya terkirim bila email atau nomor HP terdaftar dan nomor WhatsApp sudah diisi admin. Bila belum menerima tautan, hubungi admin untuk memperbarui nomor Anda.
        </p>

        <a href="{{ route('login') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
            <x-icon name="arrow-left" class="size-4" />
            Kembali ke halaman masuk
        </a>
    </div>
@endsection
