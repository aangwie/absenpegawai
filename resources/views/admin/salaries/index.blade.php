@extends('layouts.app')

@section('title', 'Pengaturan Gaji')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Pengaturan gaji pegawai</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Tetapkan skema gaji pokok (bulanan, mingguan, atau harian) dan upah lembur per jam untuk masing-masing pegawai.</p>
        </div>
        <a href="{{ route('admin.payroll.index') }}" class="btn-secondary">
            <x-icon name="chart" class="size-4" />
            Lihat Rekap Gaji
        </a>
    </div>

    <x-data-table
        :paginator="$employees"
        :action="route('admin.gaji.index')"
        :search="$search"
        :per-page="$perPage"
        search-placeholder="Cari nama, email, atau kode pegawai"
        title="Skema gaji & upah lembur"
        :subtitle="$employees->total().' pegawai terdaftar'"
        card-class="card-soft-indigo"
        empty-message="Belum ada pegawai yang cocok dengan pencarian."
    >
        <x-slot:filters>
            <div class="sm:w-56">
                <x-searchable-select
                    name="pay_mode"
                    :options="['' => 'Semua jenis'] + $modes"
                    :selected="$mode"
                    label="Jenis gaji pokok"
                    placeholder="Semua jenis"
                    search-placeholder="Cari jenis gaji"
                />
            </div>
        </x-slot:filters>

        @if ($employees->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="cash" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada pegawai</p>
                <p class="text-xs text-slate-400 dark:text-slate-500">Tambahkan pegawai terlebih dahulu pada menu Data Pegawai.</p>
                <a href="{{ route('admin.pegawai.create') }}" class="btn-primary mt-4">Tambah Pegawai</a>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Gaji Pokok</th>
                        <th class="table-th">Upah Lembur / Jam</th>
                        <th class="table-th">Jam Normal</th>
                        <th class="table-th">Batas Lembur</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($employees as $employee)
                        @php $setting = $employee->salarySetting; @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">
                                        {{ mb_strtoupper(mb_substr($employee->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $employee->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $employee->employee_code ?: $employee->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td">
                                @if ($setting?->hasRate())
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $setting->baseRateLabel() }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $setting->modeLabel() }}</p>
                                @else
                                    <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Belum diatur</span>
                                @endif
                            </td>
                            <td class="table-td">
                                @if ($setting)
                                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ rupiah($setting->overtime_rate) }}</span><span class="text-xs text-slate-500 dark:text-slate-400">/jam</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="table-td">{{ $setting ? $setting->work_hours_per_day.' jam' : '—' }}</td>
                            <td class="table-td">{{ $setting ? (float) $setting->overtime_threshold_hours.' jam' : '—' }}</td>
                            <td class="table-td">
                                @if ($employee->is_active)
                                    <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Aktif</span>
                                @else
                                    <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">Nonaktif</span>
                                @endif
                            </td>
                            <td class="table-td text-right">
                                <a href="{{ route('admin.pegawai.gaji.edit', $employee) }}" class="btn-primary !px-3 !py-1.5 text-xs">
                                    <x-icon name="adjustments" class="size-4" />
                                    Atur Gaji
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @endif
    </x-data-table>
@endsection
