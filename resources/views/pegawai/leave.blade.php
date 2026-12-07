@extends('layouts.app')

@section('title', 'Ijin & Cuti')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card card-soft-sky card-body">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Ajukan ijin</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            Ajukan ijin, sakit, atau cuti agar ketidakhadiran Anda tercatat resmi dan tidak dianggap alpha.
                        </p>
                    </div>
                    <span class="stat-icon bg-sky-50 dark:bg-sky-500/10 text-sky-600 dark:text-sky-400"><x-icon name="document" /></span>
                </div>

                <form method="POST" action="{{ route('pegawai.izin.store') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="type" class="label">Jenis pengajuan</label>
                        <select id="type" name="type" class="input" required>
                            @foreach ($typeOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', \App\Models\LeaveRequest::TYPE_IZIN) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="start_date" class="label">Tanggal mulai</label>
                            <input id="start_date" name="start_date" type="date" class="input"
                                   value="{{ old('start_date', $defaultStart->toDateString()) }}"
                                   min="{{ now()->toDateString() }}" required>
                        </div>
                        <div>
                            <label for="end_date" class="label">Tanggal selesai</label>
                            <input id="end_date" name="end_date" type="date" class="input"
                                   value="{{ old('end_date', $defaultStart->toDateString()) }}"
                                   min="{{ now()->toDateString() }}" required>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Isi tanggal selesai sama dengan tanggal mulai bila hanya satu hari.
                    </p>

                    <div>
                        <label for="reason" class="label">Keterangan</label>
                        <textarea id="reason" name="reason" rows="4" class="input"
                                  placeholder="Contoh: keperluan keluarga di luar kota" required>{{ old('reason') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Minimal 10 karakter agar admin memahami alasan Anda.</p>
                    </div>

                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="check" class="size-4" />
                        Kirim Pengajuan
                    </button>
                </form>
            </div>
            <div class="card card-soft-violet overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Riwayat pengajuan</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $requests->count() }} pengajuan</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">{{ $pendingCount }} menunggu</span>
                        <span class="badge bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 ring-sky-600/20 dark:ring-sky-500/30">{{ $approvedDays }} hari disetujui</span>
                    </div>
                </div>

                @if ($requests->isEmpty())
                    <div class="p-10 text-center">
                        <x-icon name="document" class="mx-auto size-9 text-slate-300" />
                        <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada pengajuan ijin</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pengajuan yang Anda kirim akan muncul di sini.</p>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($requests as $leaveRequest)
                            <li class="px-5 py-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-200 dark:ring-slate-700">{{ $leaveRequest->typeLabel() }}</span>
                                            <span class="badge {{ $leaveRequest->statusClasses() }}">{{ $leaveRequest->statusLabel() }}</span>
                                            <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $leaveRequest->periodLabel() }}</span>
                                        </div>
                                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">{{ $leaveRequest->reason }}</p>
                                        <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                                            {{ $leaveRequest->daysCount() }} hari ·
                                            diajukan {{ $leaveRequest->created_at->diffForHumans() }}
                                            @if ($leaveRequest->reviewer)
                                                · diproses {{ $leaveRequest->reviewer->name }}
                                            @endif
                                        </p>
                                        @if ($leaveRequest->admin_note)
                                            <p class="mt-1 text-xs text-brand-700 dark:text-brand-300">Catatan admin: {{ $leaveRequest->admin_note }}</p>
                                        @endif
                                    </div>

                                    @if ($leaveRequest->isPending())
                                        <form method="POST" action="{{ route('pegawai.izin.destroy', $leaveRequest) }}"
                                              onsubmit="return confirm('Batalkan pengajuan {{ mb_strtolower($leaveRequest->typeLabel()) }} tanggal {{ $leaveRequest->periodLabel() }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-secondary !px-3 !py-2 text-xs text-rose-600 dark:text-rose-400">
                                                <x-icon name="x-mark" class="size-4" />
                                                Batalkan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="space-y-6">
            <div class="card card-soft-emerald card-body">
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Ketentuan ijin</h2>
                <ul class="mt-4 space-y-3 text-sm text-slate-600 dark:text-slate-400">
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-sky-50 dark:bg-sky-500/10 text-sky-600 dark:text-sky-400"><x-icon name="sun" class="size-4" /></span>
                        <span>Hari Minggu kini tetap bisa absen. Bila Anda libur di hari Minggu, ajukan <strong class="text-slate-900 dark:text-slate-100">Ijin</strong> agar tercatat.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><x-icon name="check-circle" class="size-4" /></span>
                        <span>Pengajuan harus disetujui admin. Setelah disetujui, hari tersebut ditandai ijin pada rekap.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400"><x-icon name="warning" class="size-4" /></span>
                        <span>Pengajuan yang masih menunggu atau sudah disetujui tidak boleh tumpang tindih tanggalnya.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="stat-icon size-9 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400"><x-icon name="x-circle" class="size-4" /></span>
                        <span>Pengajuan yang masih menunggu dapat Anda batalkan sendiri. Pengajuan yang sudah diproses hanya bisa dihapus admin.</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-slate-800/50 p-4 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                <p class="font-semibold text-slate-700 dark:text-slate-300">Catatan</p>
                <p class="mt-1">Hari yang tercatat ijin tidak dihitung sebagai hari masuk pada rekap gaji.</p>
            </div>
        </div>
    </div>
@endsection
