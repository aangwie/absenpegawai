@extends('layouts.app')

@section('title', 'Tambah Admin')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Tambah admin</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Buat akun administrator baru dengan akses penuh ke panel.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn-secondary">
            <x-icon name="arrow-left" class="size-4" />
            Kembali
        </a>
    </div>

    @include('admin.users._form')
@endsection
