@extends('layouts.app')

@section('title', 'Pengajuan Lembur')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card card-body">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Ajukan masuk hari Minggu</h2>
                        <p class="mt-1 text-sm text-slate-500">Hari Minggu adalah hari libur. Pengajuan yang disetujui admin memungkinkan Anda absen masuk pada tanggal tersebut.</p>
                    </div>
                    <span class="stat-icon bg-amber-50 text-amber-600"><x-icon name="sun" /></span>
                </div>

                <form method="POST" action="{{ route('pegawai.lembur.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="requested_date" class="label">Tanggal lembur (hari Minggu)</label>
                        <input id="requested_date" name="requested_date" type="date" class="input" value="{{ old('requested_date', $nextSunday->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                        <p class="mt-1 text-xs text-slate-500">Minggu terdekat: {{ tanggal_indonesia($nextSunday, 'l, j F Y') }}</p>
                    </div>

                    <div>
                        <label for="reason" class="label">Alasan lembur</label>
                        <textarea id="reason" name="reason" rows="4" class="input" placeholder="Contoh: menyelesaikan pekerjaan produksi yang tertunda" required>{{ old('reason') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">Minimal 10 karakter agar admin memahami kebutuhan lembur.</p>
                    </div>

                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="check" class="size-4" />
                        Kirim Pengajuan
                    </button>
                </form>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Riwayat pengajuan</h3>
                    <p class="text-xs text-slate-500">{{ $requests->count() }} pengajuan</p>
                </div>

                @if ($requests->isEmpty())
                    <div class="p-8 text-center">
                        <x-icon name="calendar" class="mx-auto size-8 text-slate-300" />
                        <p class="mt-2 text-sm font-medium text-slate-600">Belum ada pengajuan lembur</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($requests as $request)
                            <div class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ tanggal_indonesia($request->requested_date, 'l, j F Y') }}</p>
                                        <p class="text-xs text-slate-500">Diajukan {{ $request->created_at->diffForHumans() }}</p>
                                    </div>
                                    <span class="badge {{ $request->statusClasses() }}">{{ $request->statusLabel() }}</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600">{{ $request->reason }}</p>

                                @if ($request->admin_note)
                                    <p class="mt-2 rounded-lg bg-slate-50 p-2 text-xs text-slate-600">Catatan admin: {{ $request->admin_note }}</p>
                                @endif

                                @if ($request->reviewed_at)
                                    <p class="mt-1 text-xs text-slate-400">Diproses {{ $request->reviewed_at->diffForHumans() }}@if ($request->reviewer) oleh {{ $request->reviewer->name }}@endif</p>
                                @endif

                                @if ($request->isPending())
                                    <form method="POST" action="{{ route('pegawai.lembur.destroy', $request) }}" class="mt-2" onsubmit="return confirm('Batalkan pengajuan lembur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Batalkan pengajuan</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <div class="space-y-6">
            <div class="card card-body">
                <h3 class="text-sm font-semibold text-slate-900">Cara kerja lembur</h3>
                <ol class="mt-3 space-y-3 text-sm text-slate-600">
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">1</span> Pilih tanggal hari Minggu dan tulis alasan lembur.</li>
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">2</span> Admin meninjau dan menyetujui pengajuan Anda.</li>
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">3</span> Setelah disetujui, lakukan absen masuk dan pulang seperti biasa.</li>
                    <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">4</span> Jam lembur dihitung otomatis setelah 9 jam kerja pada hari tersebut.</li>
                </ol>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
                <p class="flex items-center gap-1.5 font-semibold"><x-icon name="warning" class="size-4" /> Perhatian</p>
                <p class="mt-1">Pengajuan hanya untuk hari Minggu. Absen di hari Minggu tanpa persetujuan admin akan ditolak oleh sistem.</p>
            </div>
        </div>

    </div>
@endsection
