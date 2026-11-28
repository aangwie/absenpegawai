@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
    @php
        $isComplete = $todayAttendance?->check_out_at !== null;
        $canCheckIn = $todayAttendance === null
            && $canCheckInWindow
            && (! $today->isSunday() || $todayOvertimeRequest?->isApproved());
    @endphp

    <div class="grid gap-4 sm:gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-4 sm:space-y-6 lg:col-span-2">
            @if ($today->isSunday() && $todayAttendance === null && ! $todayOvertimeRequest?->isApproved())
                <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <x-icon name="sun" class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                        <div>
                            <p class="text-sm font-semibold text-amber-900 dark:text-amber-100">Hari Minggu adalah hari libur</p>
                            <p class="text-sm text-amber-700 dark:text-amber-300">
                                @if ($todayOvertimeRequest?->isPending())
                                    Pengajuan lembur Anda masih menunggu persetujuan admin.
                                @else
                                    Absen masuk hanya bisa dilakukan setelah pengajuan lembur disetujui admin.
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('pegawai.lembur') }}" class="btn-primary shrink-0 bg-amber-600 hover:bg-amber-700">Ajukan Lembur</a>
                </div>
            @endif

            <div class="card card-soft-violet card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 sm:text-lg">
                            @if ($todayAttendance === null)
                                Absen Masuk
                            @elseif (! $isComplete)
                                Absen Pulang
                            @else
                                Absensi Selesai
                            @endif
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 sm:text-sm">{{ tanggal_indonesia($today, 'l, j F Y') }}</p>
                    </div>
                    <span class="badge shrink-0 bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">
                        <x-icon name="clock" class="size-3.5" />
                        <span data-live-clock>{{ now()->format('H:i:s') }}</span> WIB
                    </span>
                </div>

                @if ($todayAttendance === null)
                    <form method="POST" action="{{ route('pegawai.absensi.masuk') }}" enctype="multipart/form-data" class="mt-5 space-y-4" data-attendance-form>
                        @csrf
                        @include('pegawai.partials.photo-field')

                        <button type="submit" class="btn-primary w-full" @disabled(! $canCheckIn)>
                            <x-icon name="camera" class="size-4" />
                            Kirim Absen Masuk
                        </button>
                        @if (! $canCheckIn)
                            <p class="text-center text-xs text-slate-500 dark:text-slate-400">
                                @if (! $canCheckInWindow)
                                    Absen masuk hanya bisa dilakukan pukul <strong class="text-slate-700 dark:text-slate-300">{{ $checkInWindow }}</strong>.
                                @else
                                    Tombol aktif setelah pengajuan lembur hari ini disetujui admin.
                                @endif
                            </p>
                        @endif
                    </form>
                @elseif (! $isComplete)
                    <div class="mt-4 flex items-start gap-3 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-4 text-sm leading-relaxed text-emerald-800 dark:text-emerald-200 sm:mt-5">
                        <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <p>
                            Anda sudah absen masuk pukul <strong>{{ $todayAttendance->check_in_at->format('H:i') }}</strong>.
                            Absen pulang dapat dilakukan mulai pukul <strong>{{ $checkOutAvailableAt?->format('H:i') }}</strong>
                            pada jam absen pulang <strong>{{ $checkOutWindow }}</strong>.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('pegawai.absensi.pulang') }}" enctype="multipart/form-data"
                          class="mt-4 space-y-4" data-attendance-form data-checkout-gate
                          data-available-at="{{ $checkOutAvailableAt?->toIso8601String() }}"
                          data-window-end="{{ $checkOutWindowEndAt->toIso8601String() }}"
                          data-ready-message="Absen pulang sudah bisa dilakukan.">
                        @csrf
                        @include('pegawai.partials.photo-field')

                        <div>
                            <label for="note" class="label">Catatan (opsional)</label>
                            <textarea id="note" name="note" rows="2" class="input" placeholder="Contoh: lembur menyelesaikan laporan">{{ old('note') }}</textarea>
                        </div>

                        <button type="submit" class="btn-primary w-full" data-checkout-submit @disabled(! $canCheckOut)>
                            <x-icon name="logout" class="size-4 rotate-180" />
                            Kirim Absen Pulang
                        </button>

                        <p class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3 text-center text-xs leading-relaxed text-slate-500 dark:text-slate-400" data-checkout-status>
                            @if ($canCheckOut)
                                Absen pulang sudah bisa dilakukan.
                            @elseif (! $canCheckOutWindow)
                                Tombol aktif pukul <strong class="text-slate-700 dark:text-slate-300">{{ $checkOutAvailableAt?->format('H:i') }}</strong>
                                pada jam absen pulang <strong class="text-slate-700 dark:text-slate-300">{{ $checkOutWindow }}</strong>.
                            @else
                                Tombol aktif pukul <strong class="text-slate-700 dark:text-slate-300">{{ $checkOutAvailableAt?->format('H:i') }}</strong>
                                ({{ duration_label($checkOutRemainingMinutes) }} lagi).
                            @endif
                        </p>
                    </form>

                @else
                    <div class="mt-5 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 p-5 text-center">
                        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400">
                            <x-icon name="check-circle" class="size-7" />
                        </div>
                        <p class="mt-3 text-sm font-semibold text-emerald-900 dark:text-emerald-100">Absensi hari ini sudah lengkap</p>
                        <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-300">Masuk {{ $todayAttendance->check_in_at->format('H:i') }} · Pulang {{ $todayAttendance->check_out_at->format('H:i') }} · {{ duration_label($todayAttendance->worked_minutes) }}</p>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        @if ($todayAttendance->check_in_photo_url)
                            <button type="button"
                                    class="group relative block overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                    data-lightbox="{{ $todayAttendance->check_in_photo_url }}"
                                    data-lightbox-group="absensi-hari-ini"
                                    data-lightbox-caption="Foto absen masuk · {{ $todayAttendance->check_in_at->format('H:i') }} · {{ tanggal_indonesia($today, 'j F Y') }}"
                                    aria-label="Perbesar foto absen masuk">
                                <img src="{{ $todayAttendance->check_in_photo_url }}" alt="Foto absen masuk" class="h-40 w-full object-cover transition group-hover:scale-105">
                                <span class="absolute bottom-1.5 left-1.5 rounded-md bg-slate-900/70 px-2 py-0.5 text-[11px] font-semibold text-white">Masuk</span>
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-900/0 text-white opacity-0 transition group-hover:bg-slate-900/30 group-hover:opacity-100">
                                    <x-icon name="eye" class="size-6" />
                                </span>
                            </button>
                        @endif
                        @if ($todayAttendance->check_out_photo_url)
                            <button type="button"
                                    class="group relative block overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                    data-lightbox="{{ $todayAttendance->check_out_photo_url }}"
                                    data-lightbox-group="absensi-hari-ini"
                                    data-lightbox-caption="Foto absen pulang · {{ $todayAttendance->check_out_at->format('H:i') }} · {{ tanggal_indonesia($today, 'j F Y') }}"
                                    aria-label="Perbesar foto absen pulang">
                                <img src="{{ $todayAttendance->check_out_photo_url }}" alt="Foto absen pulang" class="h-40 w-full object-cover transition group-hover:scale-105">
                                <span class="absolute bottom-1.5 left-1.5 rounded-md bg-slate-900/70 px-2 py-0.5 text-[11px] font-semibold text-white">Pulang</span>
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-900/0 text-white opacity-0 transition group-hover:bg-slate-900/30 group-hover:opacity-100">
                                    <x-icon name="eye" class="size-6" />
                                </span>
                            </button>
                        @endif
                    </div>

                    @if ($todayAttendance->note)
                        <p class="mt-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3 text-xs text-slate-600 dark:text-slate-400">Catatan: {{ $todayAttendance->note }}</p>
                    @endif

                @endif
            </div>

            <x-data-table
                :paginator="$attendances"
                :action="route('pegawai.absensi')"
                :search="$search"
                :per-page="$perPage"
                search-placeholder="Cari tanggal (mis. 2026-11) atau catatan"
                title="Riwayat bulan ini"
                :subtitle="tanggal_indonesia($today, 'F Y').' · '.$monthDays.' hari tercatat'"
        card-class="card-soft-indigo"
                empty-message="Belum ada riwayat absensi bulan ini."
            >
                <x-slot:filters>
                    <div class="flex flex-wrap items-end gap-2">
                        <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">{{ decimal_hours($monthWorkedMinutes) }} jam</span>
                        <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">{{ decimal_hours($monthOvertimeMinutes) }} jam lembur</span>
                    </div>
                </x-slot:filters>

                @if ($attendances->isEmpty())
                    <div class="p-8 text-center">
                        <x-icon name="calendar" class="mx-auto size-8 text-slate-300" />
                        <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada riwayat absensi bulan ini</p>
                    </div>
                @else
                    <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr>
                                <th class="table-th px-3 sm:px-4">Tanggal</th>
                                <th class="table-th px-3 sm:px-4">Masuk</th>
                                <th class="table-th px-3 sm:px-4">Pulang</th>
                                <th class="table-th hidden px-3 sm:table-cell sm:px-4">Durasi</th>
                                <th class="table-th hidden px-3 md:table-cell md:px-4">Lembur</th>
                                <th class="table-th px-3 sm:px-4">Foto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                            @foreach ($attendances as $attendance)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                                    <td class="table-td px-3 sm:px-4">
                                        <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $attendance->work_date->format('d M Y') }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->work_date->translatedFormat('l') }}</p>
                                    </td>
                                    <td class="table-td px-3 sm:px-4">{{ $attendance->check_in_at->format('H:i') }}</td>
                                    <td class="table-td px-3 sm:px-4">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td>
                                    <td class="table-td hidden px-3 font-semibold sm:table-cell sm:px-4">{{ duration_label($attendance->worked_minutes) }}</td>
                                    <td class="table-td hidden px-3 md:table-cell md:px-4">
                                        @if ($attendance->overtimeMinutes($setting) > 0)
                                            <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">+{{ duration_label($attendance->overtimeMinutes($setting)) }}</span>
                                        @else
                                            <span class="text-slate-400 dark:text-slate-500">—</span>
                                        @endif
                                    </td>
                                    <td class="table-td px-3 sm:px-4">
                                        <div class="flex gap-1.5">
                                            @if ($attendance->check_in_photo_url)
                                                <button type="button"
                                                        class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                        data-lightbox="{{ $attendance->check_in_photo_url }}"
                                                        data-lightbox-group="riwayat-absensi"
                                                        data-lightbox-caption="Foto masuk · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_in_at->format('H:i') }}"
                                                        title="Perbesar foto masuk"
                                                        aria-label="Perbesar foto masuk {{ $attendance->work_date->format('d/m/Y') }}">
                                                    <img src="{{ $attendance->check_in_photo_url }}" alt="Foto masuk {{ $attendance->work_date->format('d/m/Y') }}" class="size-10 object-cover transition group-hover:scale-105">
                                                </button>
                                            @endif
                                            @if ($attendance->check_out_photo_url)
                                                <button type="button"
                                                        class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                        data-lightbox="{{ $attendance->check_out_photo_url }}"
                                                        data-lightbox-group="riwayat-absensi"
                                                        data-lightbox-caption="Foto pulang · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_out_at->format('H:i') }}"
                                                        title="Perbesar foto pulang"
                                                        aria-label="Perbesar foto pulang {{ $attendance->work_date->format('d/m/Y') }}">
                                                    <img src="{{ $attendance->check_out_photo_url }}" alt="Foto pulang {{ $attendance->work_date->format('d/m/Y') }}" class="size-10 object-cover transition group-hover:scale-105">
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-data-table>

        </div>

        <div class="min-w-0 space-y-4 sm:space-y-6">
            <div class="card card-soft-emerald card-body">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Aturan absensi</h3>
                <ul class="mt-3 space-y-3 text-sm text-slate-600 dark:text-slate-400">
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400"><x-icon name="clock" class="size-4" /></span>
                        <span>Jam kerja normal <strong class="text-slate-900 dark:text-slate-100">{{ $setting->work_hours_per_day }} jam</strong> per hari, dihitung dari absen masuk sampai pulang.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400"><x-icon name="clock" class="size-4" /></span>
                        <span>Jam absen masuk <strong class="text-slate-900 dark:text-slate-100">{{ $checkInWindow }}</strong> dan jam absen pulang <strong class="text-slate-900 dark:text-slate-100">{{ $checkOutWindow }}</strong>.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><x-icon name="logout" class="size-4 rotate-180" /></span>
                        <span>Tombol absen pulang aktif <strong class="text-slate-900 dark:text-slate-100">{{ $workHours }} jam</strong> setelah absen masuk, selama masih di dalam jam absen pulang.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400"><x-icon name="sparkles" class="size-4" /></span>
                        <span>Lembur wajib diajukan dan disetujui admin. Hitungan dimulai setelah <strong class="text-slate-900 dark:text-slate-100">{{ (float) $setting->overtime_threshold_hours }} jam</strong> dan maksimal sebesar jam yang disetujui.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400"><x-icon name="sun" class="size-4" /></span>
                        <span>Hari Minggu libur. Ingin masuk? Ajukan lembur dan tunggu persetujuan admin.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><x-icon name="camera" class="size-4" /></span>
                        <span>Foto wajib dilampirkan saat absen masuk dan pulang sebagai bukti kehadiran.</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/60 p-4 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                <p class="font-semibold text-slate-700 dark:text-slate-300">Tips di HP</p>
                <p class="mt-1">Izinkan akses kamera saat diminta, lalu posisikan wajah di tengah bingkai. Jika kamera tidak berfungsi, pastikan halaman dibuka lewat HTTPS dan izin kamera browser sudah aktif.</p>
            </div>
        </div>

    </div>

    @include('pegawai.partials.camera-dialog', [
        'cameraTitle' => 'Ambil Foto Absen',
        'cameraHint' => 'Posisikan wajah di tengah kamera.',
    ])

@endsection

@push('scripts')
    @vite('resources/js/attendance.js')
@endpush
