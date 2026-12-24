@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Ringkasan hari ini</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($today, 'l, j F Y') }} · pantau kehadiran dan penggajian pegawai.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.pegawai.create') }}" class="btn-secondary flex-1 sm:flex-none">
                <x-icon name="plus" class="size-4" />
                Tambah Pegawai
            </a>
            <a href="{{ route('admin.payroll.index') }}" class="btn-primary flex-1 sm:flex-none">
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

    {{-- Pengajuan lembur menunggu: hanya 5 pengajuan terbaru, sisanya lewat modal DataTables. --}}
    <div class="card card-soft-amber overflow-hidden" data-pending-overtime-card>
        <div class="flex flex-col gap-3 border-b border-slate-100 dark:border-slate-800 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Pengajuan lembur menunggu</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    @if ($pendingRequestCount > 0)
                        Menampilkan {{ min(5, $pendingRequestCount) }} pengajuan terbaru dari {{ $pendingRequestCount }} pengajuan menunggu.
                    @else
                        Setujui agar pegawai bisa melaksanakan lembur sesuai batas jam.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($allPendingRequests->isNotEmpty())
                    <button type="button"
                            class="btn-secondary !px-3 !py-2 text-xs"
                            data-modal-open="pendingOvertimeModal">
                        <x-icon name="clipboard" class="size-4" />
                        Lihat semua
                        <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">{{ $pendingRequestCount }}</span>
                    </button>
                @endif
                <a href="{{ route('admin.lembur.index') }}" class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800">Halaman persetujuan</a>
            </div>
        </div>

        @if ($pendingRequests->isEmpty())
            <div class="p-8 text-center">
                <x-icon name="check-circle" class="mx-auto size-8 text-emerald-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Tidak ada pengajuan menunggu</p>
                <p class="text-xs text-slate-400 dark:text-slate-500">Semua pengajuan sudah diproses.</p>
            </div>
        @else
            <div class="grid gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3">
                @foreach ($pendingRequests as $request)
                    <div class="flex flex-col rounded-xl border border-amber-200/70 bg-white/80 p-4 shadow-sm dark:border-amber-500/20 dark:bg-slate-900/60" data-pending-request>
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                                    {{ mb_strtoupper(mb_substr($request->user->name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $request->user->name }}</p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($request->requested_date, 'l, j F Y') }}</p>
                                </div>
                            </div>
                            <span class="badge shrink-0 bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">Menunggu</span>
                        </div>

                        <p class="mt-2 line-clamp-3 flex-1 text-sm text-slate-600 dark:text-slate-400">{{ $request->reason }}</p>
                        <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">Diajukan {{ $request->created_at->diffForHumans() }}</p>

                        <form method="POST" action="{{ route('admin.lembur.approve', $request) }}" class="mt-3 space-y-2">
                            @csrf
                            <div class="grid gap-2 sm:grid-cols-[minmax(0,7.5rem)_minmax(0,1fr)]">
                                <div>
                                    <label for="dash_hours_{{ $request->id }}" class="label !mb-1 !text-xs">Batas jam</label>
                                    <input id="dash_hours_{{ $request->id }}" name="approved_hours" type="number" min="0.5" max="24" step="0.5" class="input !py-2 text-xs" placeholder="Contoh: 3" required>
                                </div>
                                <div>
                                    <label for="dash_note_{{ $request->id }}" class="label !mb-1 !text-xs">Catatan admin</label>
                                    <input id="dash_note_{{ $request->id }}" name="admin_note" type="text" class="input !py-2 text-xs" placeholder="Opsional">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="submit" class="btn-primary w-full !px-3 !py-2 text-xs">
                                    <x-icon name="check" class="size-4" /> Setujui
                                </button>
                                <button type="submit" formaction="{{ route('admin.lembur.reject', $request) }}" formnovalidate class="btn-danger w-full !px-3 !py-2 text-xs">
                                    <x-icon name="x-mark" class="size-4" /> Tolak
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Kartu informasi: absensi terbaru, unduhan Android, dan akses cepat dalam satu baris rapi. --}}
    <div class="grid items-stretch gap-6 lg:grid-cols-2 xl:grid-cols-3">
        <div class="card card-soft-sky flex h-full flex-col overflow-hidden">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Absensi terbaru</h3>
                <a href="{{ route('admin.absensi.index') }}" class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800">Detail</a>
            </div>
            @if ($recentAttendances->isEmpty())
                <p class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada data absensi.</p>
            @else
                <div class="flex-1 divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($recentAttendances as $attendance)
                        <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-5">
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

        <div class="card card-body card-soft-violet flex h-full flex-col lg:col-span-2 xl:col-span-1">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Akses cepat</h3>
                <span class="badge bg-white/80 text-brand-700 ring-brand-200 dark:bg-slate-900/60 dark:text-brand-300 dark:ring-brand-500/30">Menu admin</span>
            </div>
            <div class="mt-3 grid flex-1 content-start gap-2 sm:grid-cols-2 xl:grid-cols-1">
                <a href="{{ route('admin.pegawai.index') }}" class="nav-link border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/40">
                    <x-icon name="users" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                    <span class="min-w-0 truncate">Kelola data pegawai</span>
                    <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-slate-400 dark:text-slate-500" />
                </a>
                <a href="{{ route('admin.absensi.index') }}" class="nav-link border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/40">
                    <x-icon name="clipboard" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                    <span class="min-w-0 truncate">Monitoring absensi</span>
                    <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-slate-400 dark:text-slate-500" />
                </a>
                <a href="{{ route('admin.lembur.index') }}" class="nav-link border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/40">
                    <x-icon name="calendar" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                    <span class="min-w-0 truncate">Persetujuan lembur</span>
                    @if ($pendingRequestCount > 0)
                        <span class="ml-auto inline-flex min-w-5 shrink-0 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">{{ $pendingRequestCount > 99 ? '99+' : $pendingRequestCount }}</span>
                    @else
                        <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-slate-400 dark:text-slate-500" />
                    @endif
                </a>
                <a href="{{ route('admin.izin.index') }}" class="nav-link border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/40">
                    <x-icon name="document" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                    <span class="min-w-0 truncate">Persetujuan ijin</span>
                    @if ($pendingLeaveCount > 0)
                        <span class="ml-auto inline-flex min-w-5 shrink-0 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">{{ $pendingLeaveCount > 99 ? '99+' : $pendingLeaveCount }}</span>
                    @else
                        <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-slate-400 dark:text-slate-500" />
                    @endif
                </a>
                <a href="{{ route('admin.gaji.index') }}" class="nav-link border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/40">
                    <x-icon name="cash" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                    <span class="min-w-0 truncate">Pengaturan gaji pokok</span>
                    <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-slate-400 dark:text-slate-500" />
                </a>
                <a href="{{ route('admin.payroll.index') }}" class="nav-link border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/40">
                    <x-icon name="chart" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                    <span class="min-w-0 truncate">Rekap gaji bulanan</span>
                    <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-slate-400 dark:text-slate-500" />
                </a>
                <a href="{{ route('admin.pengaturan.index') }}" class="nav-link border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/40">
                    <x-icon name="cog-6-tooth" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                    <span class="min-w-0 truncate">Pengaturan &amp; update aplikasi</span>
                    <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-slate-400 dark:text-slate-500" />
                </a>
            </div>
            <div class="mt-4 rounded-xl bg-brand-700 p-3 text-xs text-brand-100">
                <p class="font-semibold text-white">Aturan penggajian</p>
                <p class="mt-1">Gaji pokok bisa diatur per bulan, per minggu, atau per hari. Upah lembur dibayar per jam hanya untuk pengajuan yang disetujui admin, maksimal sesuai batas jam yang disetujui.</p>
            </div>
        </div>
    </div>

    @if ($allPendingRequests->isNotEmpty())
        {{-- Modal DataTables seluruh pengajuan lembur yang menunggu persetujuan. --}}
        <div id="pendingOvertimeModal"
             class="fixed inset-0 z-[70] hidden p-3 sm:p-6"
             role="dialog"
             aria-modal="true"
             aria-labelledby="pendingOvertimeModalTitle"
             data-modal>
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" data-modal-close></div>

            <div class="relative mx-auto flex h-full max-h-[94dvh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-800 px-4 py-4 sm:px-5">
                    <div class="min-w-0">
                        <h3 id="pendingOvertimeModalTitle" class="text-base font-semibold text-slate-900 dark:text-slate-100">Pengajuan lembur menunggu</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $pendingRequestCount }} pengajuan · cari, urutkan, dan proses langsung dari tabel.</p>
                    </div>
                    <button type="button" class="btn-ghost !p-2" data-modal-close aria-label="Tutup modal">
                        <x-icon name="x-mark" class="size-5" />
                    </button>
                </div>

                <div class="flex min-h-0 flex-1 flex-col" data-datatable data-page-size="10">
                    <div class="flex flex-col gap-2 border-b border-slate-100 px-4 py-3 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="relative w-full sm:max-w-xs">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                            <input type="search"
                                   class="input !py-2 pl-9 text-xs"
                                   placeholder="Cari pegawai, tanggal, alasan..."
                                   autocomplete="off"
                                   aria-label="Cari pengajuan lembur"
                                   data-datatable-search>
                        </div>
                        <div class="flex items-center gap-2">
                            <label for="pendingOvertimePageSize" class="text-xs text-slate-500 dark:text-slate-400">Baris</label>
                            <select id="pendingOvertimePageSize" class="input !w-auto !py-2 text-xs" aria-label="Jumlah baris per halaman" data-datatable-page-size>
                                <option value="5">5</option>
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                    </div>

                    <div class="min-h-0 flex-1 overflow-auto">
                        <table class="min-w-[52rem] divide-y divide-slate-100 dark:divide-slate-800" data-datatable-table>
                            <thead class="sticky top-0 z-10 bg-slate-50/95 dark:bg-slate-800/95 backdrop-blur">
                                <tr>
                                    <th class="table-th" aria-sort="none">
                                        <button type="button" class="inline-flex items-center gap-1 text-left uppercase tracking-wide" data-datatable-sort="0">
                                            Pegawai <span class="text-slate-400" data-sort-indicator>↕</span>
                                        </button>
                                    </th>
                                    <th class="table-th" aria-sort="none">
                                        <button type="button" class="inline-flex items-center gap-1 text-left uppercase tracking-wide" data-datatable-sort="1">
                                            Tanggal lembur <span class="text-slate-400" data-sort-indicator>↕</span>
                                        </button>
                                    </th>
                                    <th class="table-th" aria-sort="none">
                                        <button type="button" class="inline-flex items-center gap-1 text-left uppercase tracking-wide" data-datatable-sort="2">
                                            Diajukan <span class="text-slate-400" data-sort-indicator>↕</span>
                                        </button>
                                    </th>
                                    <th class="table-th" aria-sort="none">
                                        <button type="button" class="inline-flex items-center gap-1 text-left uppercase tracking-wide" data-datatable-sort="3">
                                            Alasan <span class="text-slate-400" data-sort-indicator>↕</span>
                                        </button>
                                    </th>
                                    <th class="table-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                                @foreach ($allPendingRequests as $request)
                                    <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/60" data-datatable-row>
                                        <td class="table-td align-top">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $request->user->name }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $request->user->employee_code ?: $request->user->email }}</p>
                                        </td>
                                        <td class="table-td align-top" data-sort-value="{{ $request->requested_date->toDateString() }}">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $request->requested_date->format('d M Y') }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $request->requested_date->translatedFormat('l') }}</p>
                                        </td>
                                        <td class="table-td align-top" data-sort-value="{{ $request->created_at->format('Y-m-d H:i:s') }}">
                                            <p class="text-slate-700 dark:text-slate-300">{{ $request->created_at->format('d M Y H:i') }}</p>
                                            <p class="text-xs text-slate-400 dark:text-slate-500">{{ $request->created_at->diffForHumans() }}</p>
                                        </td>
                                        <td class="table-td whitespace-normal align-top" data-sort-value="{{ mb_strtolower($request->reason) }}">
                                            <p class="max-w-xs text-sm text-slate-700 dark:text-slate-300">{{ $request->reason }}</p>
                                        </td>
                                        <td class="table-td align-top">
                                            <form method="POST" action="{{ route('admin.lembur.approve', $request) }}" class="flex min-w-56 flex-col gap-2">
                                                @csrf
                                                <div class="flex gap-2">
                                                    <div class="w-24 shrink-0">
                                                        <label for="modal_hours_{{ $request->id }}" class="label !mb-1 !text-[11px]">Batas jam</label>
                                                        <input id="modal_hours_{{ $request->id }}" name="approved_hours" type="number" min="0.5" max="24" step="0.5" class="input !py-1.5 text-xs" placeholder="3" required>
                                                    </div>
                                                    <div class="min-w-0 flex-1">
                                                        <label for="modal_note_{{ $request->id }}" class="label !mb-1 !text-[11px]">Catatan</label>
                                                        <input id="modal_note_{{ $request->id }}" name="admin_note" type="text" class="input !py-1.5 text-xs" placeholder="Opsional">
                                                    </div>
                                                </div>
                                                <div class="flex gap-2">
                                                    <button type="submit" class="btn-primary flex-1 !px-2 !py-1.5 text-xs">
                                                        <x-icon name="check" class="size-4" /> Setujui
                                                    </button>
                                                    <button type="submit" formaction="{{ route('admin.lembur.reject', $request) }}" formnovalidate class="btn-danger flex-1 !px-2 !py-1.5 text-xs">
                                                        <x-icon name="x-mark" class="size-4" /> Tolak
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p class="hidden p-8 text-center text-sm text-slate-500 dark:text-slate-400" data-datatable-empty>Tidak ada pengajuan yang cocok dengan pencarian.</p>
                    </div>

                    <div class="flex flex-col gap-2 border-t border-slate-100 px-4 py-3 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <p class="text-xs text-slate-500 dark:text-slate-400" data-datatable-info></p>
                        <div class="flex items-center gap-2">
                            <button type="button" class="btn-secondary !px-3 !py-1.5 text-xs" data-datatable-prev>Sebelumnya</button>
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300" data-datatable-page></span>
                            <button type="button" class="btn-secondary !px-3 !py-1.5 text-xs" data-datatable-next>Berikutnya</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
