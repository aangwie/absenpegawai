@extends('layouts.app')

@section('title', 'Tambah Pegawai')

@section('content')
    <div>
        <a href="{{ route('admin.pegawai.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
            <x-icon name="arrow-left" class="size-4" />
            Kembali ke data pegawai
        </a>
        <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Tambah pegawai</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Buat akun pegawai baru. Setelah dibuat, atur gaji dan tarif lemburnya.</p>
    </div>

    @include('admin.employees._form')
@endsection
