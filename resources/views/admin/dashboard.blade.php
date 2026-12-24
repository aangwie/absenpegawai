@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Ringkasan hari ini</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($today, 'l, j F Y') }} · pantau kehadiran dan penggajian pegawai.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.pegawai.create') }}" class="btn-secondary">
                <x-icon name="plus" class="size-4" />
                Tambah Pegawai
            </a>
            <a href="{{ route('admin.payroll.index') }}" class="btn-primary">
                <x-icon name="cash" class="size-4" />
                Rekap Gaji
            </a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-body card-violet">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Pegawai aktif</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ $employeeCount }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Akun pegawai aktif</p>
                </div>
                <span class="stat-icon bg-white text-brand-600 shadow-sm dark:bg-white/10 dark:text-brand-300"><x-icon name="users" /></span>
            </div>
        </div>
        <div class="card card-body card-emerald">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Hadir hari ini</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ $presentToday }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pegawai sudah absen masuk</p>
                </div>
                <span class="stat-icon bg-white text-emerald-600 shadow-sm dark:bg-white/10 dark:text-emerald-300"><x-icon name="check-circle" /></span>
            </div>
        </div>
        <div class="card card-body card-amber">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Pengajuan lembur</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ $pendingRequestCount }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Menunggu persetujuan</p>
                </div>
                <span class="stat-icon bg-white text-amber-600 shadow-sm dark:bg-white/10 dark:text-amber-300"><x-icon name="calendar" /></span>
            </div>
        </div>
        <div class="card card-body card-sky">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Total gaji bulan ini</p>
                    <p class="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ rupiah($grandTotals['total_pay']) }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $grandTotals['employees'] }} pegawai · {{ decimal_hours($grandTotals['worked_minutes']) }} jam</p>
                </div>
                <span class="stat-icon bg-white text-sky-600 shadow-sm dark:bg-white/10 dark:text-sky-300"><x-icon name="cash" /></span>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-soft-amber overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Pengajuan lembur menunggu</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Setujui agar pegawai bisa absen di hari Minggu</p>
                </div>
                <a href="{{ route('admin.lembur.index') }}" class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800">Lihat semua</a>
            </div>

            @if ($pendingRequests->isEmpty())
                <div class="p-8 text-center">
                    <x-icon name="check-circle" class="mx-auto size-8 text-emerald-300" />
                    <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Tidak ada pengajuan menunggu</p>
                    <p class="text-xs text-slate-400 dark:text-slate-500">Semua pengajuan sudah diproses.</p>
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($pendingRequests as $request)
                        <div class="px-5 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">
                                        {{ mb_strtoupper(mb_substr($request->user->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $request->user->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($request->requested_date, 'l, j F Y') }}</p>
                                    </div>
                                </div>
                                <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Menunggu</span>
                            </div>
                            <p class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">{{ $request->reason }}</p>
                            <form method="POST" action="{{ route('admin.lembur.approve', $request) }}" class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                                @csrf
                                <input name="admin_note" type="text" class="input !py-2 text-xs" placeholder="Catatan admin (opsional)">
                                <div class="flex shrink-0 gap-2">
                                    <button type="submit" class="btn-primary !px-3 !py-2 text-xs">
                                        <x-icon name="check" class="size-4" /> Setujui
                                    </button>
                                    <button type="submit" formaction="{{ route('admin.lembur.reject', $request) }}" class="btn-danger !px-3 !py-2 text-xs">
                                        <x-icon name="x-mark" class="size-4" /> Tolak
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>

        <div class="space-y-6">
            <div class="card card-soft-sky overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Absensi terbaru</h3>
                    <a href="{{ route('admin.absensi.index') }}" class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800">Detail</a>
                </div>
                @if ($recentAttendances->isEmpty())
                    <p class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada data absensi.</p>
                @else
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($recentAttendances as $attendance)
                            <div class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div class="flex shrink-0 gap-1">
                                        @if ($attendance->check_in_photo_url)
                                            <button type="button"
                                                    class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                    data-lightbox="{{ $attendance->check_in_photo_url }}"
                                                    data-lightbox-group="admin-absensi-terbaru"
                                                    data-lightbox-caption="Foto absen masuk · {{ $attendance->user->name }} · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_in_at->format('H:i') }}"
                                                    aria-label="Perbesar foto absen masuk {{ $attendance->user->name }}">
                                                <img src="{{ $attendance->check_in_photo_url }}" alt="Foto masuk {{ $attendance->user->name }}" class="size-10 object-cover transition group-hover:scale-105">
                                            </button>
                                        @endif
                                        @if ($attendance->check_out_photo_url)
                                            <button type="button"
                                                    class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                    data-lightbox="{{ $attendance->check_out_photo_url }}"
                                                    data-lightbox-group="admin-absensi-terbaru"
                                                    data-lightbox-caption="Foto absen pulang · {{ $attendance->user->name }} · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_out_at->format('H:i') }}"
                                                    aria-label="Perbesar foto absen pulang {{ $attendance->user->name }}">
                                                <img src="{{ $attendance->check_out_photo_url }}" alt="Foto pulang {{ $attendance->user->name }}" class="size-10 object-cover transition group-hover:scale-105">
                                            </button>
                                        @endif
                                        @unless ($attendance->check_in_photo_url || $attendance->check_out_photo_url)
                                            <span class="flex size-10 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500">
                                                <x-icon name="camera" class="size-4" />
                                            </span>
                                        @endunless
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $attendance->user->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->work_date->format('d M') }} · {{ $attendance->check_in_at->format('H:i') }}–{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</p>
                                    </div>
                                </div>
                                <span class="badge shrink-0 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">{{ duration_label($attendance->worked_minutes) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @include('partials.android-apk-card', ['androidRelease' => $androidRelease])

            <div class="card card-body card-soft-violet">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Akses cepat</h3>
                <div class="mt-3 space-y-2">
                    <a href="{{ route('admin.pegawai.index') }}" class="nav-link border border-slate-200 dark:border-slate-800">
                        <x-icon name="users" class="size-5 text-brand-600 dark:text-brand-400" />
                        Kelola data pegawai
                        <x-icon name="chevron-right" class="ml-auto size-4 text-slate-400 dark:text-slate-500" />
                    </a>
                    <a href="{{ route('admin.absensi.index') }}" class="nav-link border border-slate-200 dark:border-slate-800">
                        <x-icon name="clipboard" class="size-5 text-brand-600 dark:text-brand-400" />
                        Monitoring absensi
                        <x-icon name="chevron-right" class="ml-auto size-4 text-slate-400 dark:text-slate-500" />
                    </a>
                    <a href="{{ route('admin.lembur.index') }}" class="nav-link border border-slate-200 dark:border-slate-800">
                        <x-icon name="calendar" class="size-5 text-brand-600 dark:text-brand-400" />
                        Persetujuan lembur
                        <x-icon name="chevron-right" class="ml-auto size-4 text-slate-400 dark:text-slate-500" />
                    </a>
                    <a href="{{ route('admin.gaji.index') }}" class="nav-link border border-slate-200 dark:border-slate-800">
                        <x-icon name="cash" class="size-5 text-brand-600 dark:text-brand-400" />
                        Pengaturan gaji pokok
                        <x-icon name="chevron-right" class="ml-auto size-4 text-slate-400 dark:text-slate-500" />
                    </a>
                    <a href="{{ route('admin.payroll.index') }}" class="nav-link border border-slate-200 dark:border-slate-800">
                        <x-icon name="chart" class="size-5 text-brand-600 dark:text-brand-400" />
                        Rekap gaji bulanan
                        <x-icon name="chevron-right" class="ml-auto size-4 text-slate-400 dark:text-slate-500" />
                    </a>
                    <a href="{{ route('admin.pengaturan.index') }}" class="nav-link border border-slate-200 dark:border-slate-800">
                        <x-icon name="cog-6-tooth" class="size-5 text-brand-600 dark:text-brand-400" />
                        Pengaturan &amp; update aplikasi
                        <x-icon name="chevron-right" class="ml-auto size-4 text-slate-400 dark:text-slate-500" />
                    </a>
                </div>
            </div>

            <div class="rounded-2xl bg-brand-700 p-4 text-xs text-brand-100">
                <p class="font-semibold text-white">Aturan penggajian</p>
                <p class="mt-1">Gaji pokok bisa diatur per bulan, per minggu, atau per hari. Upah lembur dibayar per jam hanya untuk pengajuan yang disetujui admin, maksimal sesuai batas jam yang disetujui.</p>
            </div>
        </div>

    </div>
@endsection
