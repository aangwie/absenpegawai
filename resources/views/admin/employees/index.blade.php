@extends('layouts.app')

@section('title', 'Data Pegawai')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Data pegawai</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola akun pegawai, status aktif, dan pengaturan gajinya.</p>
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
        card-class="card-soft-violet"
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
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada pegawai</p>
                <p class="text-xs text-slate-400 dark:text-slate-500">Tambahkan pegawai pertama untuk memulai.</p>
                <a href="{{ route('admin.pegawai.create') }}" class="btn-primary mt-4">Tambah Pegawai</a>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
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
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($employees as $employee)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">
                                        {{ mb_strtoupper(mb_substr($employee->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $employee->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $employee->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td">{{ $employee->employee_code ?: '—' }}</td>
                            <td class="table-td">{{ $employee->position ?: '—' }}</td>
                            <td class="table-td">
                                @if ($employee->salarySetting?->hasRate())
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $employee->salarySetting->baseRateLabel() }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $employee->salarySetting->modeLabel() }}</p>
                                @else
                                    <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Belum diatur</span>
                                @endif
                            </td>
                            <td class="table-td">
                                @if ($employee->salarySetting)
                                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ rupiah($employee->salarySetting->overtime_rate) }}</span><span class="text-xs text-slate-500 dark:text-slate-400">/jam</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="table-td">
                                @if ($employee->is_active)
                                    <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Aktif</span>
                                @else
                                    <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">Nonaktif</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex justify-end gap-1">
                                    <form method="POST" action="{{ route('admin.pegawai.reset-link', $employee) }}"
                                          onsubmit="return confirm('Kirim tautan reset password ke WhatsApp {{ $employee->name }}?');">
                                        @csrf
                                        <button type="submit" class="btn-ghost !px-2 !py-1.5 text-xs text-emerald-700 dark:text-emerald-300"
                                                title="{{ $employee->phone ? 'Kirim tautan reset password via WhatsApp ke '.$employee->phone : 'Nomor WhatsApp belum diisi' }}"
                                                @disabled(blank($employee->phone))>
                                            <x-icon name="chat-bubble-left-right" class="size-4" />
                                            WA
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.pegawai.gaji.edit', $employee) }}" class="btn-ghost !px-2 !py-1.5 text-xs" title="Atur gaji">
                                        <x-icon name="cash" class="size-4" />
                                        Gaji
                                    </a>
                                    <a href="{{ route('admin.pegawai.edit', $employee) }}" class="btn-ghost !px-2 !py-1.5 text-xs" title="Edit pegawai">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.pegawai.destroy', $employee) }}"
                                          onsubmit="return confirm('Hapus pegawai {{ $employee->name }} beserta SELURUH riwayatnya (absensi, lembur, ijin, gaji, dan semua foto)? Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost !px-2 !py-1.5 text-xs text-rose-600 dark:text-rose-400" title="Hapus pegawai">
                                            <x-icon name="trash" class="size-4" />
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @endif
    </x-data-table>
@endsection
