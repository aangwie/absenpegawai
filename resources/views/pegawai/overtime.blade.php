@extends('layouts.app')

@section('title', 'Pengajuan Lembur')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card card-soft-amber card-body">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Ajukan lembur</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Semua lembur harus diajukan lebih dulu. Admin menentukan jam lembur yang disetujui, dan jam tersebut yang dipakai untuk rekap.</p>
                    </div>
                    <span class="stat-icon bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400"><x-icon name="sun" /></span>
                </div>

                <form method="POST" action="{{ route('pegawai.lembur.store') }}" class="mt-5 space-y-4">
                    @csrf

                    @if ($activeRequest)
                        <div class="flex items-start gap-3 rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-200">
                            <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <div>
                                <p class="font-semibold">Masih ada lembur yang belum diselesaikan</p>
                                <p class="mt-0.5">
                                    Lembur tanggal {{ tanggal_indonesia($activeRequest->requested_date, 'j F Y') }}
                                    ({{ $activeRequest->approvedHoursLabel() }}) belum diakhiri.
                                    Tekan <strong>Akhiri Lembur</strong> pada riwayat di bawah sebelum mengajukan lembur baru.
                                </p>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="requested_date" class="label">Tanggal lembur</label>
                        <input id="requested_date" name="requested_date" type="date" class="input" value="{{ old('requested_date', $defaultDate->toDateString()) }}" min="{{ now()->toDateString() }}" required @disabled($activeRequest !== null)>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Lembur mulai dihitung setelah jam pulang, yaitu {{ $setting->work_hours_per_day }} jam setelah absen masuk (contoh masuk 07:00 → lembur mulai 15:00). Berlaku sama untuk hari kerja maupun hari Minggu.</p>
                    </div>

                    <div>
                        <label for="reason" class="label">Alasan lembur</label>
                        <textarea id="reason" name="reason" rows="4" class="input" placeholder="Contoh: menyelesaikan pekerjaan produksi yang tertunda" required @disabled($activeRequest !== null)>{{ old('reason') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Minimal 10 karakter agar admin memahami kebutuhan lembur.</p>
                    </div>

                    <button type="submit" class="btn-primary w-full" data-overtime-request-submit @disabled($activeRequest !== null)>
                        <x-icon name="check" class="size-4" />
                        {{ $activeRequest ? 'Selesaikan Lembur Terlebih Dahulu' : 'Kirim Pengajuan' }}
                    </button>

                    @if ($activeRequest)
                        <p class="text-center text-xs text-slate-500 dark:text-slate-400">
                            Tombol aktif kembali setelah lembur tanggal
                            {{ tanggal_indonesia($activeRequest->requested_date, 'j F Y') }} diakhiri atau waktunya habis.
                        </p>
                    @endif
                </form>
            </div>

            <div class="card card-soft-violet overflow-hidden">
                <div class="border-b border-slate-100 dark:border-slate-800 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Riwayat pengajuan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $requests->count() }} pengajuan</p>
                </div>

                @if ($requests->isEmpty())
                    <div class="p-8 text-center">
                        <x-icon name="calendar" class="mx-auto size-8 text-slate-300" />
                        <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada pengajuan lembur</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($requests as $request)
                            <div class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ tanggal_indonesia($request->requested_date, 'l, j F Y') }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">Diajukan {{ $request->created_at->diffForHumans() }}</p>
                                    </div>
                                    <span class="badge {{ $request->statusClasses() }}">{{ $request->statusLabel() }}</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $request->reason }}</p>

                                @if ($request->isApproved() && $request->hasApprovedHours())
                                    @php
                                        $sessionState = $request->sessionState();
                                        $sessionStart = $request->sessionStartAt();
                                        $sessionDeadline = $request->sessionDeadlineAt();
                                        $sessionEnd = $request->sessionEndAt();
                                        $paidMinutes = $request->paidOvertimeMinutes();
                                        $remainingSeconds = $request->sessionRemainingSeconds();
                                        $remainingLabel = sprintf(
                                            '%02d:%02d:%02d',
                                            intdiv($remainingSeconds, 3600),
                                            intdiv($remainingSeconds % 3600, 60),
                                            $remainingSeconds % 60
                                        );
                                        $elapsedMinutes = $sessionState === 'running' && $sessionStart
                                            ? min($request->approvedMinutes(), max(0, (int) round($sessionStart->diffInMinutes(now()))))
                                            : 0;
                                        $usedMinutes = in_array($sessionState, ['ended', 'expired'], true) ? $paidMinutes : $elapsedMinutes;
                                        $progress = $request->approvedMinutes() > 0
                                            ? min(100, (int) round($usedMinutes / $request->approvedMinutes() * 100))
                                            : 0;
                                        $canFinish = $sessionStart !== null
                                            && in_array($sessionState, ['waiting', 'running'], true);
                                    @endphp

                                    <div class="mt-3 rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/70 dark:bg-amber-500/10 p-3"
                                         data-state="{{ $sessionState }}"
                                         @if ($sessionDeadline && $canFinish)
                                             data-overtime-timer
                                             data-approved-minutes="{{ $request->approvedMinutes() }}"
                                             data-approved-label="{{ $request->approvedHoursLabel() }}"
                                             data-start="{{ $sessionStart?->toIso8601String() }}"
                                             data-deadline="{{ $sessionDeadline->toIso8601String() }}"
                                         @endif>
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-300">Sisa waktu lembur</p>
                                                <p class="mt-0.5 font-mono text-2xl font-bold leading-tight text-amber-900 dark:text-amber-100" data-overtime-remaining>
                                                    @if (in_array($sessionState, ['running', 'waiting'], true))
                                                        {{ $remainingLabel }}
                                                    @else
                                                        00:00:00
                                                    @endif
                                                </p>
                                                <p class="mt-1 text-xs text-amber-800 dark:text-amber-200" data-overtime-status>
                                                    @switch($sessionState)
                                                        @case('waiting')
                                                            @if ($sessionStart)
                                                                Lembur dimulai pukul {{ $sessionStart->format('H:i') }} dan berakhir pukul {{ $sessionDeadline?->format('H:i') }}.
                                                            @else
                                                                Menunggu absen masuk pada {{ tanggal_indonesia($request->requested_date, 'j F Y') }}. Hitungan lembur dimulai otomatis.
                                                            @endif
                                                            @break
                                                        @case('running')
                                                            Lembur berjalan sampai pukul {{ $sessionDeadline?->format('H:i') }}. Tekan "Akhiri Lembur" bila sudah selesai.
                                                            @break
                                                        @case('ended')
                                                            Lembur diakhiri pukul {{ $sessionEnd?->format('H:i') }}. Rekap lembur {{ duration_label($paidMinutes) }} sesuai jam yang disetujui admin.
                                                            @break
                                                        @case('expired')
                                                            Waktu lembur berakhir otomatis pukul {{ $sessionDeadline?->format('H:i') }}. Rekap lembur {{ duration_label($paidMinutes) }} sesuai jam yang disetujui admin.
                                                            @break
                                                    @endswitch
                                                </p>
                                            </div>
                                            @if ($canFinish)
                                                <span class="badge shrink-0 bg-white/70 dark:bg-slate-900/70 text-amber-800 dark:text-amber-200 ring-amber-300 dark:ring-amber-500/40" data-overtime-badge>
                                                    {{ $sessionState === 'running' ? 'Lembur berjalan' : 'Menunggu dimulai' }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            <span class="rounded-full bg-white/70 dark:bg-slate-900/70 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:text-amber-200">
                                                Jam disetujui: {{ $request->approvedHoursLabel() }}
                                            </span>
                                            <span class="rounded-full bg-white/70 dark:bg-slate-900/70 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:text-amber-200">
                                                Rekap lembur: {{ duration_label($paidMinutes) }}
                                            </span>
                                        </div>
                                        <div class="mt-3">
                                            <div class="flex items-center justify-between text-[11px] font-medium text-amber-800 dark:text-amber-200">
                                                <span data-overtime-used>Terpakai {{ duration_label($usedMinutes) }} dari {{ $request->approvedHoursLabel() }}</span>
                                                <span data-overtime-progress-label>{{ $progress }}%</span>
                                            </div>
                                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-amber-200 dark:bg-amber-500/20">
                                                <div class="h-full rounded-full bg-amber-500" style="width: {{ $progress }}%" data-overtime-progress></div>
                                            </div>
                                        </div>

                                        @if ($sessionState === 'running')
                                            <details class="mt-3 rounded-xl border border-brand-200 dark:border-brand-500/30 bg-white dark:bg-slate-900" data-overtime-progress-panel>
                                                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-xl bg-brand-50 dark:bg-brand-500/10 px-3 py-2 text-xs font-semibold text-brand-700 dark:text-brand-300 transition hover:bg-brand-100 dark:hover:bg-brand-500/20">
                                                    <span class="flex items-center gap-2">
                                                        <x-icon name="camera" class="size-4" />
                                                        Ambil Bukti Proses Lembur
                                                    </span>
                                                    <span class="rounded-full bg-white dark:bg-slate-900 px-2 py-0.5 text-[11px] font-bold text-brand-700 dark:text-brand-300">
                                                        {{ $request->progressPhotos->count() }} foto
                                                    </span>
                                                </summary>

                                                <form method="POST"
                                                      action="{{ route('pegawai.lembur.bukti', $request) }}"
                                                      enctype="multipart/form-data"
                                                      class="space-y-3 p-3"
                                                      data-photo-form>
                                                    @csrf

                                                    <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                                        Ambil foto kondisi pekerjaan selama lembur berlangsung. Bisa diambil lebih dari sekali sebagai bukti proses.
                                                    </p>

                                                    @include('pegawai.partials.photo-field', [
                                                        'photoName' => 'progress_photo',
                                                        'photoLabel' => 'Foto proses lembur wajib diambil',
                                                        'photoHint' => 'Foto langsung dari kamera perangkat. Tidak bisa memilih berkas dari galeri.',
                                                    ])

                                                    <button type="submit" class="btn-primary w-full" data-photo-submit>
                                                        <x-icon name="camera" class="size-4" />
                                                        Simpan Foto Proses
                                                    </button>
                                                </form>
                                            </details>
                                        @endif

                                        @if ($canFinish)
                                            <details class="mt-3 rounded-xl border border-rose-200 dark:border-rose-500/30 bg-white dark:bg-slate-900" data-overtime-finish-panel>
                                                <summary class="flex cursor-pointer list-none items-center justify-center gap-2 rounded-xl bg-rose-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-700">
                                                    <x-icon name="stop" class="size-4" />
                                                    Akhiri Lembur
                                                </summary>

                                                <form method="POST"
                                                      action="{{ route('pegawai.lembur.selesai', $request) }}"
                                                      enctype="multipart/form-data"
                                                      class="space-y-3 p-3"
                                                      data-photo-form>
                                                    @csrf

                                                    <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                                        Ambil foto bukti lembur lewat kamera, lalu kirim. Sesi diakhiri sekarang, tetapi rekap tetap dihitung {{ $request->approvedHoursLabel() }} sesuai jam yang disetujui admin.
                                                    </p>

                                                    @include('pegawai.partials.photo-field', [
                                                        'photoLabel' => 'Foto bukti lembur wajib diambil',
                                                        'photoHint' => 'Foto langsung dari kamera (tidak bisa memilih berkas). Pastikan wajah dan pekerjaan terlihat.',
                                                    ])

                                                    <button type="submit"
                                                            class="btn-danger w-full"
                                                            data-overtime-finish
                                                            @disabled($sessionState !== 'running')>
                                                        <x-icon name="stop" class="size-4" />
                                                        Kirim Bukti &amp; Akhiri Lembur
                                                    </button>

                                                    @if ($sessionState !== 'running')
                                                        <p class="text-center text-xs text-slate-500 dark:text-slate-400" data-overtime-finish-hint>
                                                            Tombol aktif otomatis saat waktu lembur dimulai pukul
                                                            {{ $sessionStart?->format('H:i') }}.
                                                        </p>
                                                    @endif
                                                </form>
                                            </details>
                                        @endif
                                    </div>

                                    @if ($request->progressPhotos->isNotEmpty())
                                        <div class="mt-2 rounded-lg bg-slate-50 dark:bg-slate-800/50 p-2">
                                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                                Bukti proses lembur ({{ $request->progressPhotos->count() }})
                                            </p>
                                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                @foreach ($request->progressPhotos as $index => $progressPhoto)
                                                    <button type="button"
                                                            class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                            data-lightbox="{{ $progressPhoto->photo_url }}"
                                                            data-lightbox-group="proses-lembur-{{ $request->id }}"
                                                            data-lightbox-caption="Bukti proses lembur ke-{{ $index + 1 }} · {{ tanggal_indonesia($request->requested_date, 'j F Y') }} · {{ $progressPhoto->timeLabel() }}"
                                                            title="Perbesar bukti proses lembur"
                                                            aria-label="Perbesar bukti proses lembur pukul {{ $progressPhoto->timeLabel() }}">
                                                        <img src="{{ $progressPhoto->photo_url }}" alt="Bukti proses lembur pukul {{ $progressPhoto->timeLabel() }}" class="size-12 object-cover transition group-hover:scale-105">
                                                        <span class="absolute inset-x-0 bottom-0 bg-slate-900/70 py-0.5 text-center text-[9px] font-semibold text-white">{{ $progressPhoto->timeLabel() }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($request->overtime_photo_url)
                                        <div class="mt-2 flex items-center gap-2 rounded-lg bg-slate-50 dark:bg-slate-800/50 p-2">
                                            <button type="button"
                                                    class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                    data-lightbox="{{ $request->overtime_photo_url }}"
                                                    data-lightbox-group="bukti-lembur"
                                                    data-lightbox-caption="Bukti lembur · {{ tanggal_indonesia($request->requested_date, 'j F Y') }} · {{ $request->overtime_ended_at?->format('H:i') ?? $sessionEnd?->format('H:i') }}"
                                                    title="Perbesar bukti lembur"
                                                    aria-label="Perbesar bukti lembur {{ tanggal_indonesia($request->requested_date, 'j F Y') }}">
                                                <img src="{{ $request->overtime_photo_url }}" alt="Bukti lembur {{ tanggal_indonesia($request->requested_date, 'j F Y') }}" class="size-12 object-cover transition group-hover:scale-105">
                                            </button>
                                            <div>
                                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Bukti lembur</p>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                                    Diambil {{ $request->overtime_ended_at?->format('H:i') ?? $sessionEnd?->format('H:i') ?? '—' }}
                                                    · {{ duration_label($paidMinutes) }}
                                                </p>
                                            </div>
                                        </div>
                                    @endif
                                @endif

                                @if ($request->admin_note)
                                    <p class="mt-2 rounded-lg bg-slate-50 dark:bg-slate-800/50 p-2 text-xs text-slate-600 dark:text-slate-400">Catatan admin: {{ $request->admin_note }}</p>
                                @endif

                                @if ($request->reviewed_at)
                                    <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Diproses {{ $request->reviewed_at->diffForHumans() }}@if ($request->reviewer) oleh {{ $request->reviewer->name }}@endif</p>
                                @endif

                                @if ($request->isPending())
                                    <form method="POST" action="{{ route('pegawai.lembur.destroy', $request) }}" class="mt-2" onsubmit="return confirm('Batalkan pengajuan lembur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:text-rose-700">Batalkan pengajuan</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <div class="space-y-6">
            <div class="card card-soft-indigo card-body">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Cara kerja lembur</h3>
                <ol class="mt-3 space-y-3 text-sm text-slate-600 dark:text-slate-400">
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">1</span> Pilih tanggal lembur dan tulis alasannya.</li>
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">2</span> Admin menyetujui sekaligus menentukan jam lembur yang dipakai untuk rekap.</li>
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">3</span> Setelah disetujui, lakukan absen masuk dan pulang seperti biasa. Lembur mulai dihitung setelah jam pulang yang ditetapkan.</li>
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">4</span> Saat pekerjaan selesai, tekan <strong>Akhiri Lembur</strong> dan ambil foto bukti lewat kamera.</li>
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">5</span> Rekap lembur selalu memakai jam yang disetujui admin, meskipun sesi diakhiri lebih awal.</li>
                </ol>
            </div>

            <div class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4 text-xs text-amber-800 dark:text-amber-200">
                <p class="flex items-center gap-1.5 font-semibold"><x-icon name="warning" class="size-4" /> Perhatian</p>
                <p class="mt-1">Lembur tanpa persetujuan admin tidak dihitung. Lembur yang disetujui dihitung pada rekap sebesar jam yang disetujui admin.</p>
            </div>
        </div>

    </div>

    @include('pegawai.partials.camera-dialog', [
        'cameraTitle' => 'Ambil Foto Bukti Lembur',
        'cameraHint' => 'Foto diambil langsung dari kamera sebagai bukti lembur.',
    ])

@endsection

@push('scripts')
    @vite(['resources/js/attendance.js', 'resources/js/overtime.js'])
@endpush
