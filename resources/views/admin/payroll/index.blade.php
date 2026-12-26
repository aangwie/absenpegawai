@extends('layouts.app')

@section('title', 'Rekap Gaji')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Rekap gaji bulanan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Gaji pokok mengikuti skema bulanan/mingguan/harian dan lembur hanya dihitung dari pengajuan yang disetujui admin.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.payroll.export-excel', ['month' => $monthValue, 'employee_id' => $employeeId, 'search' => $search]) }}" class="btn-primary">
                <x-icon name="download" class="size-4" />
                Export Excel
            </a>
            <a href="{{ route('admin.payroll.export', ['month' => $monthValue, 'employee_id' => $employeeId, 'search' => $search]) }}" class="btn-secondary">
                <x-icon name="download" class="size-4" />
                Export CSV
            </a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-body card-violet">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Pegawai</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $grandTotals['employees'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($month, 'F Y') }}</p>
        </div>
        <div class="card card-body card-emerald">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Hari masuk</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $grandTotals['days'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ decimal_hours($grandTotals['worked_minutes']) }} jam kerja</p>
        </div>
        <div class="card card-body card-amber">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Jam lembur</p>
            <p class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ decimal_hours($grandTotals['overtime_minutes']) }} jam</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ rupiah($grandTotals['overtime_pay']) }} upah lembur</p>
        </div>
        <div class="card card-body card-sky">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Total gaji</p>
            <p class="mt-2 text-xl font-bold text-slate-900 dark:text-slate-100">{{ rupiah($grandTotals['total_pay']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ rupiah($grandTotals['base_pay']) }} gaji pokok</p>
        </div>
    </div>

    <x-data-table
        :paginator="$recaps"
        :action="route('admin.payroll.index')"
        :search="$search"
        :per-page="$perPage"
        search-placeholder="Cari nama, email, atau kode pegawai"
        title="Rincian per pegawai"
        :subtitle="$recaps->total().' pegawai · klik detail untuk rincian harian'"
        card-class="card-soft-emerald"
        empty-message="Belum ada pegawai aktif yang cocok."
    >
        <x-slot:filters>
            <div class="sm:w-44">
                <label for="month" class="label">Bulan</label>
                <input id="month" name="month" type="month" value="{{ $monthValue }}" class="input">
            </div>
            <div class="sm:w-56">
                <x-searchable-select
                    name="employee_id"
                    :options="$employeeOptions"
                    :selected="$employeeId"
                    label="Pegawai"
                    placeholder="Semua pegawai"
                    search-placeholder="Cari nama atau kode pegawai"
                />
            </div>
        </x-slot:filters>

        @if ($recaps->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="cash" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada pegawai aktif</p>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Gaji Pokok</th>
                        <th class="table-th">Hari Masuk</th>
                        <th class="table-th">Jam Kerja</th>
                        <th class="table-th">Lembur</th>
                        <th class="table-th">Upah Lembur</th>
                        <th class="table-th">Total Gaji</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($recaps as $recap)
                        @php
                            $employee = $recap['employee'];
                            $setting = $recap['setting'];
                            $totals = $recap['totals'];
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $employee->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $employee->employee_code ?: $employee->email }}</p>
                            </td>
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ rupiah($totals['base_pay']) }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $setting->baseRateLabel() }}</p>
                            </td>
                            <td class="table-td">{{ $totals['days'] }}</td>
                            <td class="table-td">{{ decimal_hours($totals['worked_minutes']) }} jam</td>
                            <td class="table-td">
                                @if ($totals['overtime_minutes'] > 0)
                                    <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">{{ decimal_hours($totals['overtime_minutes']) }} jam</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ rupiah($totals['overtime_pay']) }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ rupiah($setting->overtime_rate) }}/jam</p>
                            </td>
                            <td class="table-td font-bold text-slate-900 dark:text-slate-100">{{ rupiah($totals['total_pay']) }}</td>
                            <td class="table-td text-right">
                                <a href="{{ route('admin.payroll.show', ['employee' => $employee, 'month' => $monthValue]) }}" class="btn-ghost !px-2 !py-1.5 text-xs">
                                    Detail
                                    <x-icon name="chevron-right" class="size-4" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <td class="table-td font-semibold text-slate-900 dark:text-slate-100">Total (semua filter)</td>
                        <td class="table-td font-semibold">{{ rupiah($grandTotals['base_pay']) }}</td>
                        <td class="table-td font-semibold">{{ $grandTotals['days'] }}</td>
                        <td class="table-td font-semibold">{{ decimal_hours($grandTotals['worked_minutes']) }} jam</td>
                        <td class="table-td font-semibold text-amber-700 dark:text-amber-300">{{ decimal_hours($grandTotals['overtime_minutes']) }} jam</td>
                        <td class="table-td font-semibold">{{ rupiah($grandTotals['overtime_pay']) }}</td>
                        <td class="table-td font-bold text-brand-700 dark:text-brand-300">{{ rupiah($grandTotals['total_pay']) }}</td>
                        <td class="table-td"></td>
                    </tr>
                </tfoot>
            </table>

        @endif
    </x-data-table>

    <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-slate-800/50 p-4 text-xs text-slate-500 dark:text-slate-400">
        <p class="font-semibold text-slate-700 dark:text-slate-300">Dasar perhitungan</p>
        <p class="mt-1">Hari masuk dihitung jika absen masuk dan absen pulang lengkap. Gaji bulanan memakai gaji pokok tetap (hari diabaikan), gaji mingguan memakai (hari masuk ÷ 4) × gaji mingguan, dan gaji harian memakai hari masuk × gaji harian. Upah lembur = jam lembur × upah lembur per jam, dan rekap lembur selalu memakai jam yang disetujui admin.</p>
    </div>
@endsection
