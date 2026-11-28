@extends('layouts.app')

@section('title', 'Detail Rekap Gaji')

@section('content')
    @php
        $employee = $recap['employee'];
        $setting = $recap['setting'];
        $totals = $recap['totals'];
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('admin.payroll.index', ['month' => $monthValue]) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke rekap gaji
            </a>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ $employee->name }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $employee->position ?: 'Pegawai' }} · {{ $employee->employee_code ?: $employee->email }} · {{ tanggal_indonesia($month, 'F Y') }}</p>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.print()" class="btn-secondary">
                <x-icon name="printer" class="size-4" />
                Cetak
            </button>
            <a href="{{ route('admin.pegawai.gaji.edit', $employee) }}" class="btn-primary">
                <x-icon name="cash" class="size-4" />
                Atur Gaji
            </a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-body card-violet">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Hari masuk</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $totals['days'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ decimal_hours($totals['worked_minutes']) }} jam kerja</p>
        </div>
        <div class="card card-body card-amber">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Jam lembur</p>
            <p class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ decimal_hours($totals['overtime_minutes']) }} jam</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ rupiah($setting->overtime_rate) }}/jam</p>
        </div>
        <div class="card card-body card-emerald">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Gaji pokok</p>
            <p class="mt-2 text-xl font-bold text-slate-900 dark:text-slate-100">{{ rupiah($totals['base_pay']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $setting->baseRateLabel() }}</p>
        </div>
        <div class="card card-body card-sky">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Total diterima</p>
            <p class="mt-2 text-xl font-bold text-brand-700 dark:text-brand-300">{{ rupiah($totals['total_pay']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Termasuk upah lembur</p>
        </div>
    </div>

    <div class="card card-body card-soft-violet">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Pengaturan gaji aktif</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Dipakai untuk menghitung rekap bulan ini.</p>
            </div>
            <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">{{ $setting->modeLabel() }}</span>
        </div>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-4">
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                <dt class="text-xs text-slate-500 dark:text-slate-400">Gaji pokok</dt>
                <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $setting->baseRateLabel() }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                <dt class="text-xs text-slate-500 dark:text-slate-400">Dasar hitung gaji pokok</dt>
                <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $setting->calculationLabel() }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                <dt class="text-xs text-slate-500 dark:text-slate-400">Jam normal / batas lembur</dt>
                <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $setting->work_hours_per_day }} jam / {{ (float) $setting->overtime_threshold_hours }} jam</dd>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                <dt class="text-xs text-slate-500 dark:text-slate-400">Upah lembur</dt>
                <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ rupiah($setting->overtime_rate) }}/jam</dd>
            </div>
        </dl>
    </div>

    <x-data-table
        :paginator="$rows"
        :action="route('admin.payroll.show', ['employee' => $employee])"
        :search="$search"
        :per-page="$perPage"
        :preserve="['month' => $monthValue]"
        search-placeholder="Cari tanggal atau catatan"
        title="Rincian harian"
        :subtitle="$rows->total().' baris · total di bawah adalah total bulan ini'"
        card-class="card-soft-rose"
        empty-message="Belum ada absensi pada bulan ini."
    >
        @if ($rows->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="calendar" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada absensi pada bulan ini</p>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Masuk</th>
                        <th class="table-th">Pulang</th>
                        <th class="table-th">Durasi</th>
                        <th class="table-th">Normal</th>
                        <th class="table-th">Lembur</th>
                        <th class="table-th">Gaji Pokok</th>
                        <th class="table-th">Upah Lembur</th>
                        <th class="table-th">Subtotal</th>
                        <th class="table-th">Foto</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($rows as $row)
                        @php $attendance = $row['attendance']; @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $attendance->work_date->format('d M Y') }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->work_date->translatedFormat('l') }}</p>
                            </td>
                            <td class="table-td">{{ $attendance->check_in_at->format('H:i') }}</td>
                            <td class="table-td">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td>
                            <td class="table-td">{{ duration_label($attendance->worked_minutes) }}</td>
                            <td class="table-td">
                                @if ($row['is_paid_day'])
                                    {{ duration_label($row['normal_minutes']) }}
                                @else
                                    <span class="text-xs text-amber-700 dark:text-amber-300">Libur</span>
                                @endif
                            </td>
                            <td class="table-td">
                                @if ($row['overtime_minutes'] > 0)
                                    <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">{{ duration_label($row['overtime_minutes']) }}</span>
                                    @if ($row['approved_request'])
                                        <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Disetujui {{ $row['approved_request']->approvedHoursLabel() }}</p>
                                    @endif
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="table-td">
                                @if ($setting->pay_mode === \App\Models\SalarySetting::MODE_MONTHLY)
                                    <span class="text-slate-400 dark:text-slate-500">—</span>
                                @elseif ($row['is_paid_day'])
                                    {{ rupiah($row['base_pay']) }}
                                @else
                                    <span class="text-xs text-amber-700 dark:text-amber-300">Lembur</span>
                                @endif
                            </td>
                            <td class="table-td">{{ rupiah($row['overtime_pay']) }}</td>
                            <td class="table-td font-semibold text-slate-900 dark:text-slate-100">{{ rupiah($row['total_pay']) }}</td>
                            <td class="table-td">
                                <div class="flex gap-1.5">
                                    @if ($attendance->check_in_photo_url)
                                        <a href="{{ $attendance->check_in_photo_url }}" target="_blank" title="Foto masuk">
                                            <img src="{{ $attendance->check_in_photo_url }}" alt="Foto masuk {{ $attendance->work_date->format('d/m/Y') }}" class="size-9 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-slate-700">
                                        </a>
                                    @endif
                                    @if ($attendance->check_out_photo_url)
                                        <a href="{{ $attendance->check_out_photo_url }}" target="_blank" title="Foto pulang">
                                            <img src="{{ $attendance->check_out_photo_url }}" alt="Foto pulang {{ $attendance->work_date->format('d/m/Y') }}" class="size-9 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-slate-700">
                                        </a>
                                    @endif
                                    @if (! $attendance->check_in_photo_url && ! $attendance->check_out_photo_url)
                                        <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <td class="table-td font-semibold text-slate-900 dark:text-slate-100" colspan="3">Total bulan ini</td>
                        <td class="table-td font-semibold">{{ duration_label($totals['worked_minutes']) }}</td>
                        <td class="table-td font-semibold">{{ duration_label($totals['normal_minutes']) }}</td>
                        <td class="table-td font-semibold text-amber-700 dark:text-amber-300">{{ duration_label($totals['overtime_minutes']) }}</td>
                        <td class="table-td font-semibold">{{ rupiah($totals['base_pay']) }}</td>
                        <td class="table-td font-semibold">{{ rupiah($totals['overtime_pay']) }}</td>
                        <td class="table-td font-bold text-brand-700 dark:text-brand-300">{{ rupiah($totals['total_pay']) }}</td>
                        <td class="table-td"></td>
                    </tr>
                </tfoot>
            </table>

        @endif
    </x-data-table>

    <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/60 p-4 text-xs text-slate-500 dark:text-slate-400">
        <p class="font-semibold text-slate-700 dark:text-slate-300">Cara membaca rekap</p>
        <p class="mt-1">Hari masuk dihitung jika absen masuk dan absen pulang lengkap. Gaji pokok: bulanan memakai gaji tetap (hari diabaikan), mingguan memakai (hari masuk ÷ 4) × gaji mingguan, harian memakai hari masuk × gaji harian. Upah lembur = menit lembur ÷ 60 × upah lembur per jam. Lembur hanya dihitung jika pengajuan disetujui admin, dimulai setelah {{ (float) $setting->overtime_threshold_hours }} jam kerja, dan maksimal sesuai jam yang disetujui.</p>
    </div>
@endsection
