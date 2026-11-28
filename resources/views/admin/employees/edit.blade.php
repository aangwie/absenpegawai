@extends('layouts.app')

@section('title', 'Edit Pegawai')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('admin.pegawai.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke data pegawai
            </a>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Edit pegawai</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $employee->name }} · {{ $employee->email }}</p>
        </div>
        <a href="{{ route('admin.pegawai.gaji.edit', $employee) }}" class="btn-secondary">
            <x-icon name="cash" class="size-4" />
            Atur Gaji
        </a>
    </div>

    @include('admin.employees._form', ['employee' => $employee])
@endsection
