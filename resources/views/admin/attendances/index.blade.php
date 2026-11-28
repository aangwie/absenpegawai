@extends('layouts.app')

@section('title', 'Monitoring Absensi')

@section('content')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Monitoring absensi</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pantau kehadiran, durasi kerja, dan foto absen pegawai per bulan.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Hari tercatat</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $summary['days'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($month, 'F Y') }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Total jam kerja</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ decimal_hours($summary['worked_minutes']) }} jam</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ duration_label($summary['worked_minutes']) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Total lembur</p>
            <p class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ decimal_hours($summary['overtime_minutes']) }} jam</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ duration_label($summary['overtime_minutes']) }}</p>
        </div>
    </div>

    <x-data-table
        :paginator="$attendances"
        :action="route('admin.absensi.index')"
        :search="$search"
        :per-page="$perPage"
        search-placeholder="Cari nama pegawai, kode, atau catatan"
        title="Daftar absensi"
        :subtitle="$attendances->total().' catatan · urut terbaru'"
        empty-message="Belum ada absensi pada periode ini."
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

        @if ($attendances->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="clipboard" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada absensi pada periode ini</p>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Masuk</th>
                        <th class="table-th">Pulang</th>
                        <th class="table-th">Durasi</th>
                        <th class="table-th">Lembur</th>
                        <th class="table-th">Foto</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($attendances as $attendance)
                        @php $setting = $attendance->user->salarySetting ?? \App\Models\SalarySetting::fallback(); @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $attendance->work_date->format('d M Y') }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->work_date->translatedFormat('l') }}</p>
                            </td>
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $attendance->user->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->user->employee_code ?: $attendance->user->email }}</p>
                            </td>
                            <td class="table-td">{{ $attendance->check_in_at->format('H:i') }}</td>
                            <td class="table-td">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td>
                            <td class="table-td font-semibold">{{ duration_label($attendance->worked_minutes) }}</td>
                            <td class="table-td">
                                @if ($attendance->overtimeMinutes($setting) > 0)
                                    <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">+{{ duration_label($attendance->overtimeMinutes($setting)) }}</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex gap-1.5">
                                    @if ($attendance->check_in_photo_url)
                                        <button type="button"
                                                class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                data-lightbox="{{ $attendance->check_in_photo_url }}"
                                                data-lightbox-group="monitoring-absensi"
                                                data-lightbox-caption="Foto masuk · {{ $attendance->user->name }} · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_in_at->format('H:i') }}"
                                                title="Perbesar foto masuk"
                                                aria-label="Perbesar foto masuk {{ $attendance->user->name }}">
                                            <img src="{{ $attendance->check_in_photo_url }}" alt="Foto masuk {{ $attendance->user->name }}" class="size-10 object-cover transition group-hover:scale-105">
                                        </button>
                                    @endif
                                    @if ($attendance->check_out_photo_url)
                                        <button type="button"
                                                class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                data-lightbox="{{ $attendance->check_out_photo_url }}"
                                                data-lightbox-group="monitoring-absensi"
                                                data-lightbox-caption="Foto pulang · {{ $attendance->user->name }} · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_out_at->format('H:i') }}"
                                                title="Perbesar foto pulang"
                                                aria-label="Perbesar foto pulang {{ $attendance->user->name }}">
                                            <img src="{{ $attendance->check_out_photo_url }}" alt="Foto pulang {{ $attendance->user->name }}" class="size-10 object-cover transition group-hover:scale-105">
                                        </button>
                                    @endif
                                    @if (! $attendance->check_in_photo_url && ! $attendance->check_out_photo_url)
                                        <span class="text-xs text-slate-400 dark:text-slate-500">Tidak ada</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @endif
    </x-data-table>
@endsection
