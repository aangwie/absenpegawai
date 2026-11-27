@extends('layouts.app')

@section('title', 'Data Pegawai')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Data pegawai</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola akun pegawai, status aktif, dan pengaturan gajinya.</p>
        </div>
        <a href="{{ route('admin.pegawai.create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Tambah Pegawai
        </a>
    </div>

    <x-data-table
        :paginator="$employees"
        :action="route('admin.pegawai.index')"
        :search="$search"
        :per-page="$perPage"
        search-placeholder="Cari nama, email, atau kode pegawai"
        title="Daftar pegawai"
        :subtitle="$employees->total().' pegawai ditemukan'"
        empty-message="Belum ada pegawai yang cocok dengan pencarian."
    >
        <x-slot:filters>
            <div class="sm:w-44">
                <x-searchable-select
                    name="status"
                    :options="['' => 'Semua status', 'active' => 'Aktif', 'inactive' => 'Nonaktif']"
                    :selected="$status"
                    label="Status"
                    placeholder="Semua status"
                    search-placeholder="Cari status"
                />
            </div>
        </x-slot:filters>

        @if ($employees->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="users" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600">Belum ada pegawai</p>
                <p class="text-xs text-slate-400">Tambahkan pegawai pertama untuk memulai.</p>
                <a href="{{ route('admin.pegawai.create') }}" class="btn-primary mt-4">Tambah Pegawai</a>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Kode</th>
                        <th class="table-th">Jabatan</th>
                        <th class="table-th">Gaji Pokok</th>
                        <th class="table-th">Upah Lembur</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($employees as $employee)
                        <tr class="hover:bg-slate-50/70">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">
                                        {{ mb_strtoupper(mb_substr($employee->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $employee->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $employee->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td">{{ $employee->employee_code ?: '—' }}</td>
                            <td class="table-td">{{ $employee->position ?: '—' }}</td>
                            <td class="table-td">
                                @if ($employee->salarySetting?->hasRate())
                                    <p class="font-semibold text-slate-900">{{ $employee->salarySetting->baseRateLabel() }}</p>
                                    <p class="text-xs text-slate-500">{{ $employee->salarySetting->modeLabel() }}</p>
                                @else
                                    <span class="badge bg-amber-50 text-amber-700 ring-amber-600/20">Belum diatur</span>
                                @endif
                            </td>
                            <td class="table-td">
                                @if ($employee->salarySetting)
                                    <span class="font-semibold text-slate-900">{{ rupiah($employee->salarySetting->overtime_rate) }}</span><span class="text-xs text-slate-500">/jam</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="table-td">
                                @if ($employee->is_active)
                                    <span class="badge bg-emerald-50 text-emerald-700 ring-emerald-600/20">Aktif</span>
                                @else
                                    <span class="badge bg-slate-100 text-slate-600 ring-slate-200">Nonaktif</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.pegawai.gaji.edit', $employee) }}" class="btn-ghost !px-2 !py-1.5 text-xs" title="Atur gaji">
                                        <x-icon name="cash" class="size-4" />
                                        Gaji
                                    </a>
                                    <a href="{{ route('admin.pegawai.edit', $employee) }}" class="btn-ghost !px-2 !py-1.5 text-xs" title="Edit pegawai">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @endif
    </x-data-table>
@endsection
