@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
    @php
        $isComplete = $todayAttendance?->check_out_at !== null;
        $canCheckIn = $todayAttendance === null && (! $today->isSunday() || $todayOvertimeRequest?->isApproved());
    @endphp

    <div class="grid gap-4 sm:gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-4 sm:space-y-6 lg:col-span-2">
            @if ($today->isSunday() && $todayAttendance === null && ! $todayOvertimeRequest?->isApproved())
                <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <x-icon name="sun" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                        <div>
                            <p class="text-sm font-semibold text-amber-900">Hari Minggu adalah hari libur</p>
                            <p class="text-sm text-amber-700">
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

            <div class="card card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 sm:text-lg">
                            @if ($todayAttendance === null)
                                Absen Masuk
                            @elseif (! $isComplete)
                                Absen Pulang
                            @else
                                Absensi Selesai
                            @endif
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">{{ tanggal_indonesia($today, 'l, j F Y') }}</p>
                    </div>
                    <span class="badge shrink-0 bg-brand-50 text-brand-700 ring-brand-600/20">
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
                            <p class="text-center text-xs text-slate-500">Tombol aktif setelah pengajuan lembur hari ini disetujui admin.</p>
                        @endif
                    </form>
                @elseif (! $isComplete)
                    <div class="mt-4 flex items-start gap-3 rounded-xl bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-800 sm:mt-5">
                        <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600" />
                        <p>
                            Anda sudah absen masuk pukul <strong>{{ $todayAttendance->check_in_at->format('H:i') }}</strong>.
                            Absen pulang dapat dilakukan mulai pukul <strong>{{ $checkOutAvailableAt?->format('H:i') }}</strong>
                            ({{ $workHours }} jam setelah absen masuk).
                        </p>
                    </div>

                    <form method="POST" action="{{ route('pegawai.absensi.pulang') }}" enctype="multipart/form-data"
                          class="mt-4 space-y-4" data-attendance-form data-checkout-gate
                          data-available-at="{{ $checkOutAvailableAt?->toIso8601String() }}"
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

                        <p class="rounded-xl bg-slate-50 p-3 text-center text-xs leading-relaxed text-slate-500" data-checkout-status>
                            @if ($canCheckOut)
                                Absen pulang sudah bisa dilakukan.
                            @else
                                Tombol aktif pukul <strong class="text-slate-700">{{ $checkOutAvailableAt?->format('H:i') }}</strong>
                                ({{ duration_label($checkOutRemainingMinutes) }} lagi).
                            @endif
                        </p>
                    </form>

                @else
                    <div class="mt-5 rounded-2xl bg-emerald-50 p-5 text-center">
                        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                            <x-icon name="check-circle" class="size-7" />
                        </div>
                        <p class="mt-3 text-sm font-semibold text-emerald-900">Absensi hari ini sudah lengkap</p>
                        <p class="mt-1 text-xs text-emerald-700">Masuk {{ $todayAttendance->check_in_at->format('H:i') }} · Pulang {{ $todayAttendance->check_out_at->format('H:i') }} · {{ duration_label($todayAttendance->worked_minutes) }}</p>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        @if ($todayAttendance->check_in_photo_url)
                            <button type="button"
                                    class="group relative block overflow-hidden rounded-xl ring-1 ring-slate-200 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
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
                                    class="group relative block overflow-hidden rounded-xl ring-1 ring-slate-200 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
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
                        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-600">Catatan: {{ $todayAttendance->note }}</p>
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
                empty-message="Belum ada riwayat absensi bulan ini."
            >
                <x-slot:filters>
                    <div class="flex flex-wrap items-end gap-2">
                        <span class="badge bg-brand-50 text-brand-700 ring-brand-600/20">{{ decimal_hours($monthWorkedMinutes) }} jam</span>
                        <span class="badge bg-amber-50 text-amber-700 ring-amber-600/20">{{ decimal_hours($monthOvertimeMinutes) }} jam lembur</span>
                    </div>
                </x-slot:filters>

                @if ($attendances->isEmpty())
                    <div class="p-8 text-center">
                        <x-icon name="calendar" class="mx-auto size-8 text-slate-300" />
                        <p class="mt-2 text-sm font-medium text-slate-600">Belum ada riwayat absensi bulan ini</p>
                    </div>
                @else
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="table-th px-3 sm:px-4">Tanggal</th>
                                <th class="table-th px-3 sm:px-4">Masuk</th>
                                <th class="table-th px-3 sm:px-4">Pulang</th>
                                <th class="table-th hidden px-3 sm:table-cell sm:px-4">Durasi</th>
                                <th class="table-th hidden px-3 md:table-cell md:px-4">Lembur</th>
                                <th class="table-th px-3 sm:px-4">Foto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($attendances as $attendance)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="table-td px-3 sm:px-4">
                                        <p class="font-semibold text-slate-900">{{ $attendance->work_date->format('d M Y') }}</p>
                                        <p class="text-xs text-slate-500">{{ $attendance->work_date->translatedFormat('l') }}</p>
                                    </td>
                                    <td class="table-td px-3 sm:px-4">{{ $attendance->check_in_at->format('H:i') }}</td>
                                    <td class="table-td px-3 sm:px-4">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td>
                                    <td class="table-td hidden px-3 font-semibold sm:table-cell sm:px-4">{{ duration_label($attendance->worked_minutes) }}</td>
                                    <td class="table-td hidden px-3 md:table-cell md:px-4">
                                        @if ($attendance->overtimeMinutes($setting) > 0)
                                            <span class="badge bg-amber-50 text-amber-700 ring-amber-600/20">+{{ duration_label($attendance->overtimeMinutes($setting)) }}</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="table-td px-3 sm:px-4">
                                        <div class="flex gap-1.5">
                                            @if ($attendance->check_in_photo_url)
                                                <button type="button"
                                                        class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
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
                                                        class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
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
            <div class="card card-body">
                <h3 class="text-sm font-semibold text-slate-900">Aturan absensi</h3>
                <ul class="mt-3 space-y-3 text-sm text-slate-600">
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-brand-50 text-brand-600"><x-icon name="clock" class="size-4" /></span>
                        <span>Jam kerja normal <strong class="text-slate-900">{{ $setting->work_hours_per_day }} jam</strong> per hari, dihitung dari absen masuk sampai pulang.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-emerald-50 text-emerald-600"><x-icon name="logout" class="size-4 rotate-180" /></span>
                        <span>Tombol absen pulang aktif <strong class="text-slate-900">{{ $workHours }} jam</strong> setelah absen masuk, agar durasi kerja tercatat dengan benar.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-amber-50 text-amber-600"><x-icon name="sparkles" class="size-4" /></span>
                        <span>Lembur dihitung jika durasi kerja melebihi <strong class="text-slate-900">{{ (float) $setting->overtime_threshold_hours }} jam</strong>. Kelebihan dari batas tersebut dicatat sebagai lembur.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-rose-50 text-rose-600"><x-icon name="sun" class="size-4" /></span>
                        <span>Hari Minggu libur. Ingin masuk? Ajukan lembur dan tunggu persetujuan admin.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-emerald-50 text-emerald-600"><x-icon name="camera" class="size-4" /></span>
                        <span>Foto wajib dilampirkan saat absen masuk dan pulang sebagai bukti kehadiran.</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-4 text-xs leading-relaxed text-slate-500">
                <p class="font-semibold text-slate-700">Tips di HP</p>
                <p class="mt-1">Izinkan akses kamera saat diminta, lalu posisikan wajah di tengah bingkai. Jika kamera tidak berfungsi, pastikan halaman dibuka lewat HTTPS dan izin kamera browser sudah aktif.</p>
            </div>
        </div>

    </div>

    <dialog id="camera-dialog" class="m-auto max-h-[92dvh] w-[calc(100%-1.5rem)] max-w-md rounded-3xl border-0 bg-white p-0 shadow-2xl backdrop:bg-slate-900/60 sm:w-[calc(100%-2rem)]">
        <div class="max-h-[92dvh] overflow-y-auto p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Ambil Foto Absen</h2>
                    <p class="text-xs text-slate-500">Posisikan wajah di tengah kamera.</p>
                </div>
                <button type="button" class="btn-ghost p-2" data-camera-close aria-label="Tutup kamera">
                    <x-icon name="x-mark" class="size-5" />
                </button>
            </div>

            <div class="relative mt-4 aspect-[3/4] max-h-[55dvh] overflow-hidden rounded-2xl bg-slate-900">
                <video class="h-full w-full object-cover" autoplay playsinline muted data-camera-video></video>
                <p class="absolute inset-x-4 top-1/2 hidden -translate-y-1/2 rounded-xl bg-rose-600/95 p-3 text-center text-sm text-white" data-camera-error></p>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" class="btn-primary" data-camera-capture>
                    <x-icon name="camera" class="size-4" />
                    Ambil Foto
                </button>
                <button type="button" class="btn-secondary" data-camera-close>Batal</button>
            </div>
        </div>
    </dialog>

@endsection

@push('scripts')
    @vite('resources/js/attendance.js')
@endpush
