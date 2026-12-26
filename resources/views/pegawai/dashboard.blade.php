@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    @php
        $user = auth()->user();
        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));

        $status = match (true) {
            $todayAttendance === null => ['label' => 'Belum absen masuk', 'icon' => 'clock', 'classes' => 'bg-white/15 text-white ring-white/30'],
            $todayAttendance->check_out_at === null => ['label' => 'Sedang bekerja', 'icon' => 'briefcase', 'classes' => 'bg-emerald-400/20 text-emerald-50 ring-emerald-200/40'],
            default => ['label' => 'Absen selesai', 'icon' => 'check-circle', 'classes' => 'bg-white/15 text-white ring-white/30'],
        };
    @endphp

    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-600 to-indigo-500 p-6 text-white shadow-xl shadow-brand-900/20 sm:p-8">
        <div class="absolute -right-16 -top-20 size-64 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute -bottom-24 left-1/3 size-64 rounded-full bg-brand-400/20 blur-3xl"></div>

        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm font-medium text-brand-100">{{ $greeting }},</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">{{ $user->name }}</h2>
                <p class="mt-2 text-sm text-brand-100">{{ tanggal_indonesia($today, 'l, j F Y') }} · {{ $user->position ?: 'Pegawai' }}</p>

                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <span class="badge {{ $status['classes'] }}">
                        <x-icon :name="$status['icon']" class="size-4" />
                        {{ $status['label'] }}
                    </span>
                    <span class="badge bg-white/10 text-white ring-white/20">
                        <x-icon name="clock" class="size-4" />
                        <span data-live-clock>{{ now()->format('H:i:s') }}</span> WIB
                    </span>
                </div>
            </div>

            <div class="flex flex-col items-stretch gap-2 sm:items-end">
                <a href="{{ route('pegawai.absensi') }}" class="btn-secondary border-white/30 bg-white/10 text-white hover:bg-white/20">
                    <x-icon name="camera" class="size-4" />
                    {{ $todayAttendance?->check_out_at ? 'Lihat Absensi' : 'Absen Sekarang' }}
                </a>
                <p class="text-xs text-brand-100">Normal {{ $setting->work_hours_per_day }} jam/hari · Lembur mulai saat jendela pulang terbuka setelah {{ $setting->work_hours_per_day }} jam (wajib disetujui admin)</p>
            </div>
        </div>
    </section>

    @if ($today->isSunday() && $todayAttendance === null)
        <div class="flex flex-col gap-3 rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50 dark:bg-sky-500/10 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <x-icon name="sun" class="mt-0.5 size-5 shrink-0 text-sky-600 dark:text-sky-400" />
                <div>
                    <p class="text-sm font-semibold text-sky-900 dark:text-sky-100">Hari ini hari Minggu — diperlakukan seperti hari kerja</p>
                    <p class="text-sm text-sky-700 dark:text-sky-300">
                        Absen seperti hari biasa dan tetap mendapat gaji pokok. Bila hari ini libur, ajukan ijin agar tercatat resmi.
                    </p>
                </div>
            </div>
            <a href="{{ route('pegawai.izin') }}" class="btn-secondary shrink-0">Ajukan Ijin</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="card card-body card-violet">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Jam kerja 6 hari</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ decimal_hours($sixDayWorkedMinutes) }}<span class="text-sm font-medium text-slate-400 dark:text-slate-500"> jam</span></p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ duration_label($sixDayWorkedMinutes) }}</p>
                </div>
                <span class="stat-icon bg-white text-brand-600 shadow-sm dark:bg-white/10 dark:text-brand-300"><x-icon name="clock" /></span>
            </div>
        </div>

        <div class="card card-body card-amber">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Lembur 6 hari</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ decimal_hours($sixDayOvertimeMinutes) }}<span class="text-sm font-medium text-slate-400 dark:text-slate-500"> jam</span></p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ duration_label($sixDayOvertimeMinutes) }}</p>
                </div>
                <span class="stat-icon bg-white text-amber-600 shadow-sm dark:bg-white/10 dark:text-amber-300"><x-icon name="sparkles" /></span>
            </div>
        </div>

        <div class="card card-body card-emerald">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Hadir bulan ini</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ $recap['totals']['days'] }}<span class="text-sm font-medium text-slate-400 dark:text-slate-500"> hari</span></p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ decimal_hours($recap['totals']['worked_minutes']) }} jam tercatat</p>
                </div>
                <span class="stat-icon bg-white text-emerald-600 shadow-sm dark:bg-white/10 dark:text-emerald-300"><x-icon name="calendar" /></span>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-soft-violet overflow-hidden lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">6 hari terakhir</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Rekap jam kerja dan lembur harian Anda</p>
                </div>
                <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">Total {{ decimal_hours($sixDayWorkedMinutes) }} jam</span>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($lastSixDays as $day)
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex size-11 shrink-0 flex-col items-center justify-center rounded-xl {{ $day['is_sunday'] ? 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                                <span class="text-[10px] font-semibold uppercase">{{ $day['date']->translatedFormat('D') }}</span>
                                <span class="text-sm font-bold">{{ $day['date']->format('d') }}</span>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $day['date']->translatedFormat('l, j F') }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    @if ($day['attendance'])
                                        {{ $day['attendance']->check_in_at->format('H:i') }} – {{ $day['attendance']->check_out_at?->format('H:i') ?? 'belum pulang' }}
                                    @elseif ($day['leave'])
                                        {{ $day['leave']->typeLabel() }} (disetujui)
                                    @elseif ($day['is_sunday'])
                                        Hari Minggu
                                    @else
                                        Tidak ada absensi
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 pl-14 sm:pl-0">
                            @if ($day['leave'])
                                <span class="badge bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 ring-sky-600/20 dark:ring-sky-500/30">{{ $day['leave']->typeLabel() }}</span>
                            @elseif ($day['is_sunday'])
                                <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">Minggu</span>
                            @endif
                            @if ($day['has_approved_overtime'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Lembur disetujui</span>
                            @endif
                            @if ($day['overtime_minutes'] > 0)
                                <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">+{{ duration_label($day['overtime_minutes']) }} lembur</span>
                            @endif
                            <span class="text-sm font-semibold {{ $day['worked_minutes'] > 0 ? 'text-slate-900 dark:text-slate-100' : 'text-slate-400 dark:text-slate-500' }}">{{ duration_label($day['worked_minutes']) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="space-y-6">
            <div class="card card-body card-soft-emerald">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Absensi hari ini</h3>
                    <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">
                        <x-icon :name="$status['icon']" class="size-3.5" />
                        {{ $status['label'] }}
                    </span>
                </div>

                @if ($todayAttendance)
                    <dl class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">Jam masuk</dt>
                            <dd class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $todayAttendance->check_in_at->format('H:i') }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">Jam pulang</dt>
                            <dd class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $todayAttendance->check_out_at?->format('H:i') ?? '—' }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">Durasi kerja</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ duration_label($todayAttendance->worked_minutes) }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">Lembur</dt>
                            <dd class="mt-1 text-sm font-semibold text-amber-700 dark:text-amber-300">{{ duration_label($todayAttendance->overtimeMinutes($setting)) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex gap-2">
                        @if ($todayAttendance->check_in_photo_url)
                            <button type="button"
                                    class="group relative block flex-1 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                    data-lightbox="{{ $todayAttendance->check_in_photo_url }}"
                                    data-lightbox-group="beranda-hari-ini"
                                    data-lightbox-caption="Foto absen masuk · {{ $todayAttendance->check_in_at->format('H:i') }} · {{ tanggal_indonesia($today, 'j F Y') }}"
                                    aria-label="Perbesar foto absen masuk">
                                <img src="{{ $todayAttendance->check_in_photo_url }}" alt="Foto absen masuk" class="h-24 w-full object-cover transition group-hover:scale-105">
                                <span class="absolute bottom-1 left-1 rounded-md bg-slate-900/70 px-1.5 py-0.5 text-[10px] font-semibold text-white">Masuk</span>
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-900/0 text-white opacity-0 transition group-hover:bg-slate-900/30 group-hover:opacity-100">
                                    <x-icon name="eye" class="size-5" />
                                </span>
                            </button>
                        @endif
                        @if ($todayAttendance->check_out_photo_url)
                            <button type="button"
                                    class="group relative block flex-1 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                    data-lightbox="{{ $todayAttendance->check_out_photo_url }}"
                                    data-lightbox-group="beranda-hari-ini"
                                    data-lightbox-caption="Foto absen pulang · {{ $todayAttendance->check_out_at->format('H:i') }} · {{ tanggal_indonesia($today, 'j F Y') }}"
                                    aria-label="Perbesar foto absen pulang">
                                <img src="{{ $todayAttendance->check_out_photo_url }}" alt="Foto absen pulang" class="h-24 w-full object-cover transition group-hover:scale-105">
                                <span class="absolute bottom-1 left-1 rounded-md bg-slate-900/70 px-1.5 py-0.5 text-[10px] font-semibold text-white">Pulang</span>
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-900/0 text-white opacity-0 transition group-hover:bg-slate-900/30 group-hover:opacity-100">
                                    <x-icon name="eye" class="size-5" />
                                </span>
                            </button>
                        @endif
                    </div>
                @else
                    <div class="mt-4 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 p-4 text-center">
                        <x-icon name="camera" class="mx-auto size-7 text-slate-400 dark:text-slate-500" />
                        <p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-300">Belum ada absensi hari ini</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Jangan lupa absen masuk dengan foto.</p>
                        <a href="{{ route('pegawai.absensi') }}" class="btn-primary mt-3 w-full py-2 text-xs">Absen Masuk</a>
                    </div>
                @endif
            </div>

            <div class="card card-body card-soft-sky">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Pengajuan lembur</h3>
                @if ($todayOvertimeRequest)
                    <div class="mt-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($todayOvertimeRequest->requested_date, 'l, j F Y') }}</p>
                            <span class="badge {{ $todayOvertimeRequest->statusClasses() }}">{{ $todayOvertimeRequest->statusLabel() }}</span>
                        </div>
                        <p class="mt-2 line-clamp-2 text-sm text-slate-700 dark:text-slate-300">{{ $todayOvertimeRequest->reason }}</p>
                        @if ($todayOvertimeRequest->approved_hours)
                            <p class="mt-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 p-2 text-xs text-emerald-700 dark:text-emerald-300">Jam lembur disetujui: {{ $todayOvertimeRequest->approvedHoursLabel() }} (dipakai untuk rekap).</p>
                        @endif
                        @if ($todayOvertimeRequest->admin_note)
                            <p class="mt-2 rounded-lg bg-white dark:bg-slate-900 p-2 text-xs text-slate-500 dark:text-slate-400">Catatan admin: {{ $todayOvertimeRequest->admin_note }}</p>
                        @endif
                    </div>
                @endif

                <div class="mt-3 flex items-center justify-between gap-2 text-sm">
                    <span class="text-slate-500 dark:text-slate-400">{{ $pendingRequests }} pengajuan menunggu</span>
                    <a href="{{ route('pegawai.lembur') }}" class="inline-flex items-center gap-1 font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800">
                        Kelola <x-icon name="chevron-right" class="size-4" />
                    </a>
                </div>
            </div>

            @include('partials.android-apk-card', ['androidRelease' => $androidRelease])

        </div>

    </div>
@endsection

