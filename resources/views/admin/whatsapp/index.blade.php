@extends('layouts.app')

@section('title', 'WhatsApp')

@section('content')
    @php
        $state = $status['status'];
        $stateTone = match (true) {
            $state === 'connected' => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30',
            in_array($state, ['pending', 'connecting', 'initializing'], true) => 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30',
            $state === 'error' => 'bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 ring-rose-600/20 dark:ring-rose-500/30',
            default => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700',
        };
        $qrImage = $qr['qr'] ?? null;

        $logTabs = [
            ['value' => 'all', 'label' => 'Semua', 'count' => $logCounts['all']],
            ['value' => 'sent', 'label' => 'Terkirim', 'count' => $logCounts['sent']],
            ['value' => 'pending', 'label' => 'Pending', 'count' => $logCounts['pending']],
            ['value' => 'failed', 'label' => 'Gagal', 'count' => $logCounts['failed']],
        ];
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Gateway WhatsApp</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Tautkan nomor WhatsApp admin sekali saja, lalu tautan reset password pegawai dikirim otomatis lewat WhatsApp.</p>
        </div>
        <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">
            <x-icon name="shield-check" class="size-3.5" />
            Hanya admin
        </span>
    </div>

    <div
        data-wa-panel
        data-status-url="{{ route('admin.whatsapp.status') }}"
        data-qr-url="{{ route('admin.whatsapp.qr') }}"
        class="space-y-6"
    >
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card card-soft-emerald card-body lg:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="stat-icon bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><x-icon name="chat-bubble-left-right" /></span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Status koneksi</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Sesi perangkat <span class="font-mono">{{ $deviceId }}</span> pada gateway.</p>
                        </div>
                    </div>
                    <span class="badge {{ $stateTone }}" data-wa-badge>{{ $stateLabel }}</span>
                </div>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl bg-white/70 p-3 dark:bg-slate-800/50">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Nomor tertaut</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100" data-wa-number>{{ $status['phone_number'] ? '+'.$status['phone_number'] : '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-white/70 p-3 dark:bg-slate-800/50">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Server gateway</dt>
                        <dd class="mt-1 truncate font-mono text-xs font-semibold text-slate-900 dark:text-slate-100" title="{{ $baseUrl }}">{{ $baseUrl }}</dd>
                    </div>
                    <div class="rounded-xl bg-white/70 p-3 dark:bg-slate-800/50">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Mesin</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $health['engine'] ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-white/70 p-3 dark:bg-slate-800/50">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">DNS web.whatsapp.com</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $health['dns'] ?: '—' }}</dd>
                    </div>
                </dl>

                @unless ($health['success'])
                    <p class="mt-3 rounded-xl bg-rose-50 p-3 text-xs text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ $health['message'] }}
                    </p>
                @endunless

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" data-wa-refresh class="btn-secondary !px-3 !py-1.5 text-xs">
                        <x-icon name="arrow-path" class="size-3.5" />
                        Periksa status
                    </button>

                    <form method="POST" action="{{ route('admin.whatsapp.qr.reset') }}">
                        @csrf
                        <button type="submit" class="btn-secondary !px-3 !py-1.5 text-xs" title="Buat sesi baru agar QR dapat dipindai ulang">
                            <x-icon name="arrow-path" class="size-3.5" />
                            Muat ulang QR
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.whatsapp.disconnect') }}"
                          onsubmit="return confirm('Putuskan sesi WhatsApp? Nomor harus ditautkan ulang dengan memindai QR.');">
                        @csrf
                        <button type="submit" class="btn-ghost !px-3 !py-1.5 text-xs text-rose-600 dark:text-rose-400">
                            <x-icon name="x-circle" class="size-3.5" />
                            Putuskan sesi
                        </button>
                    </form>
                </div>
            </div>

            <div class="card card-soft-sky card-body">
                <div class="flex items-start gap-3">
                    <span class="stat-icon bg-sky-50 dark:bg-sky-500/10 text-sky-600 dark:text-sky-400"><x-icon name="photo" /></span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">QR pairing</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Pindai lewat WhatsApp di HP: <span class="font-semibold">Perangkat tertaut → Tautkan perangkat</span>.</p>
                    </div>
                </div>

                <div class="mt-4 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-slate-800/50 p-4 text-center">
                    <img
                        data-wa-qr
                        src="{{ $qrImage ?: '' }}"
                        alt="QR WhatsApp"
                        style="width: 14rem; height: 14rem;"
                        class="mx-auto rounded-xl bg-white p-2 shadow-sm {{ $qrImage ? '' : 'hidden' }}"
                    >

                    <p class="mx-auto mt-2 max-w-md text-xs leading-relaxed text-slate-500 dark:text-slate-400" data-wa-message>
                        {{ $qr['message'] ?? $status['message'] }}
                    </p>

                    <p class="mt-2 text-xs text-slate-400 dark:text-slate-500">
                        QR diperbarui otomatis setiap beberapa detik. Bila QR tidak muncul, tekan <span class="font-semibold">Muat ulang QR</span>.
                    </p>
                </div>
            </div>
        </div>

        {{-- Dua form utama berdampingan agar halaman tidak memanjang ke bawah. --}}
        <div class="grid gap-6 md:grid-cols-2">
            <div class="card card-soft-violet card-body flex flex-col">
                <div class="flex items-start gap-3">
                    <span class="stat-icon bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400"><x-icon name="phone" /></span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Uji kirim pesan</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Pastikan nomor sudah tertaut sebelum mengirim.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.whatsapp.test') }}" class="mt-4 flex flex-1 flex-col gap-3">
                    @csrf
                    <div>
                        <label for="whatsapp_number" class="label">Nomor tujuan</label>
                        <input id="whatsapp_number" name="whatsapp_number" type="text" class="input" value="{{ old('whatsapp_number') }}" placeholder="081234567890" required>
                        @error('whatsapp_number')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="whatsapp_message" class="label">Pesan</label>
                        <textarea id="whatsapp_message" name="whatsapp_message" rows="3" class="input" required placeholder="Tes koneksi gateway WhatsApp.">{{ old('whatsapp_message', 'Tes koneksi gateway WhatsApp dari '.config('app.name').'.') }}</textarea>
                        @error('whatsapp_message')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-primary mt-auto w-full">
                        <x-icon name="arrow-right" class="size-4" />
                        Kirim Pesan
                    </button>
                </form>
            </div>

            <div class="card card-soft-amber card-body flex flex-col">
                <div class="flex items-start gap-3">
                    <span class="stat-icon bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400"><x-icon name="cog-6-tooth" /></span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Pengaturan gateway</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Gateway mandiri berjalan dari <span class="font-mono">server.js</span> (default <span class="font-mono">{{ $defaultBaseUrl }}</span>). Bila gateway berada di server/hosting lain, ubah Base URL di sini. Boleh diisi URL skrip (<span class="font-mono">.../server.js</span>); sistem otomatis memakai alamat utamanya.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.whatsapp.update') }}" class="mt-4 flex flex-1 flex-col gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="whatsapp_base_url" class="label">Base URL gateway</label>
                        <input id="whatsapp_base_url" name="whatsapp_base_url" type="text" class="input" value="{{ old('whatsapp_base_url', $baseUrl) }}" placeholder="{{ $defaultBaseUrl }}" required>
                        @error('whatsapp_base_url')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="whatsapp_device_id" class="label">Device ID</label>
                        <input id="whatsapp_device_id" name="whatsapp_device_id" type="text" class="input" value="{{ old('whatsapp_device_id', $deviceId) }}" placeholder="{{ $defaultDeviceId }}" required>
                        @error('whatsapp_device_id')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-primary mt-auto w-full">
                        <x-icon name="check" class="size-4" />
                        Simpan Pengaturan
                    </button>
                </form>

                @if ($employeesWithoutPhone > 0)
                    <p class="mt-3 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                        {{ $employeesWithoutPhone }} pegawai aktif belum punya nomor WhatsApp sehingga tidak dapat menerima tautan reset password. Lengkapi nomornya di menu Data Pegawai.
                    </p>
                @endif
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <div class="card card-soft-indigo card-body flex flex-col">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="stat-icon bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400"><x-icon name="chat-bubble-left-right" /></span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Notifikasi pengajuan</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Admin memakai dua nomor berbeda: pengirim &amp; penerima.</p>
                        </div>
                    </div>
                    @if ($notificationsReady)
                        <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Aktif</span>
                    @else
                        <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Belum lengkap</span>
                    @endif
                </div>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl bg-white/70 p-3 dark:bg-slate-800/50">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Nomor pengirim</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $adminSender ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-white/70 p-3 dark:bg-slate-800/50">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Nomor penerima</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $adminRecipient ?: '—' }}</dd>
                    </div>
                </dl>

                @if (! $notificationsReady)
                    <p class="mt-3 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                        Isi <span class="font-semibold">dua nomor berbeda</span> pada menu User agar notifikasi lembur &amp; ijin terkirim ke admin.
                    </p>
                @endif

                @if ($senderMismatch)
                    <p class="mt-3 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                        Nomor pengirim berbeda dengan nomor yang tertaut pada QR. Pesan tetap terkirim dari nomor yang tertaut, jadi samakan nomor pengirim dengan nomor pada QR.
                    </p>
                @endif

                <div class="mt-auto pt-4">
                    <a href="{{ route('admin.user.index') }}" class="btn-secondary w-full !px-3 !py-1.5 text-xs">
                        <x-icon name="user" class="size-3.5" />
                        Atur nomor di menu User
                    </a>
                </div>
            </div>

            <div class="card card-soft-emerald card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="stat-icon bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><x-icon name="check-circle" /></span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Form status koneksi</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Isi manual kondisi gateway yang sedang dipakai lalu simpan.</p>
                        </div>
                    </div>
                    <span class="badge {{ $manualStatus === 'connected' ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700' }}">
                        {{ $manualStatus === 'connected' ? 'Terhubung' : 'Terputus' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.whatsapp.connection') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="whatsapp_server_name" class="label">Nama server gateway</label>
                        <input id="whatsapp_server_name" name="whatsapp_server_name" type="text" class="input"
                               value="{{ old('whatsapp_server_name', $serverName) }}" placeholder="Contoh: Gateway Utama / VPS Kantor" maxlength="100">
                        @error('whatsapp_server_name')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="whatsapp_connection_status" class="label">Status koneksi <span class="text-rose-500">*</span></label>
                        <select id="whatsapp_connection_status" name="whatsapp_connection_status" class="input" required>
                            <option value="connected" @selected(old('whatsapp_connection_status', $manualStatus) === 'connected')>Terhubung</option>
                            <option value="disconnected" @selected(old('whatsapp_connection_status', $manualStatus) === 'disconnected')>Terputus</option>
                        </select>
                        @error('whatsapp_connection_status')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="whatsapp_connection_note" class="label">Catatan</label>
                        <textarea id="whatsapp_connection_note" name="whatsapp_connection_note" rows="2" class="input" maxlength="255"
                                  placeholder="Contoh: QR sudah dipindai, perangkat aktif.">{{ old('whatsapp_connection_note', $manualNote) }}</textarea>
                        @error('whatsapp_connection_note')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn-primary w-full sm:col-span-2">
                        <x-icon name="check" class="size-4" />
                        Simpan Status Koneksi
                    </button>
                </form>

                @if ($statusCheckedAt)
                    <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                        Terakhir diperbarui: <span class="font-semibold">{{ \Illuminate\Support\Carbon::parse($statusCheckedAt)->translatedFormat('d M Y H:i') }}</span>
                    </p>
                @endif
            </div>
        </div>

        <div class="space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">Log pesan WhatsApp</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Semua pesan keluar dari sistem: uji kirim, notifikasi pengajuan, reset password, dan kirim ulang.</p>
                </div>
            </div>

            <div class="no-scrollbar flex gap-2 overflow-x-auto">
                @foreach ($logTabs as $tab)
                    <a href="{{ route('admin.whatsapp.index', ['status' => $tab['value'], 'search' => $search, 'per_page' => $perPage]) }}"
                       class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition {{ $logStatus === $tab['value'] ? 'bg-brand-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 ring-1 ring-slate-200 dark:ring-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                        {{ $tab['label'] }}
                        <span class="rounded-full px-1.5 py-0.5 text-xs {{ $logStatus === $tab['value'] ? 'bg-white/20' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }}">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <x-data-table
                :paginator="$logs"
                :action="route('admin.whatsapp.index')"
                :search="$search"
                :per-page="$perPage"
                :preserve="['status' => $logStatus]"
                search-placeholder="Cari nomor, pengirim, isi pesan, atau kesalahan"
                title="Riwayat pengiriman"
                :subtitle="$logs->total().' pesan ditampilkan'"
                card-class="card-soft-sky"
                empty-message="Belum ada log pesan WhatsApp."
            >
                <x-slot:actions>
                    <form method="POST" action="{{ route('admin.whatsapp.logs.clear') }}"
                          onsubmit="return confirm('Hapus semua log pesan WhatsApp? Riwayat pengiriman tidak dapat dikembalikan.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger !px-3 !py-1.5 text-xs" @disabled($logCounts['all'] === 0)>
                            <x-icon name="trash" class="size-3.5" />
                            Hapus Semua Log
                        </button>
                    </form>
                </x-slot:actions>

                @if ($logs->isEmpty())
                    <div class="p-10 text-center">
                        <x-icon name="chat-bubble-left-right" class="mx-auto size-9 text-slate-300" />
                        <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada log pesan WhatsApp</p>
                        <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Pesan yang dikirim lewat gateway akan tampil di sini beserta statusnya.</p>
                    </div>
                @else
                    <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr>
                                <th class="table-th">Waktu</th>
                                <th class="table-th">Tujuan</th>
                                <th class="table-th">Pesan</th>
                                <th class="table-th">Status</th>
                                <th class="table-th text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                            @foreach ($logs as $log)
                                <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                                    <td class="table-td align-top">
                                        <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $log->created_at->format('d M Y') }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $log->created_at->format('H:i:s') }} · {{ $log->sourceLabel() }}</p>
                                    </td>
                                    <td class="table-td align-top">
                                        <p class="font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">{{ $log->phone ? '+'.$log->phone : '—' }}</p>
                                        @if ($log->sender)
                                            <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">Dari +{{ $log->sender }}</p>
                                        @endif
                                    </td>
                                    <td class="table-td whitespace-normal align-top">
                                        <details class="max-w-md">
                                            <summary class="cursor-pointer list-none text-sm text-slate-700 dark:text-slate-300" title="Klik untuk melihat isi pesan lengkap">
                                                {{ \Illuminate\Support\Str::limit($log->message, 90) }}
                                            </summary>
                                            <p class="mt-2 whitespace-pre-line break-words rounded-lg bg-slate-50 p-2 text-xs text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">{{ $log->message }}</p>
                                        </details>
                                    </td>
                                    <td class="table-td align-top">
                                        <span class="badge {{ $log->statusClasses() }}">{{ $log->statusLabel() }}</span>
                                        @if ($log->sent_at)
                                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">{{ $log->sent_at->format('H:i:s') }}</p>
                                        @endif
                                        @if ($log->error)
                                            <p class="mt-1 max-w-xs whitespace-normal break-words text-xs text-rose-600 dark:text-rose-400">{{ $log->error }}</p>
                                        @endif
                                    </td>
                                    <td class="table-td align-top text-right">
                                        @if ($log->canBeResent())
                                            <form method="POST" action="{{ route('admin.whatsapp.logs.resend', $log) }}" class="inline-flex">
                                                @csrf
                                                <button type="submit" class="btn-secondary !px-2.5 !py-1.5 text-xs" title="Kirim ulang pesan ini">
                                                    <x-icon name="arrow-path" class="size-3.5" />
                                                    Kirim Ulang
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-data-table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Polling status + QR gateway WhatsApp (tanpa library tambahan).
        (function () {
            var panel = document.querySelector('[data-wa-panel]');
            if (!panel) return;

            var statusUrl = panel.dataset.statusUrl;
            var qrUrl = panel.dataset.qrUrl;
            var image = panel.querySelector('[data-wa-qr]');
            var message = panel.querySelector('[data-wa-message]');
            var badge = panel.querySelector('[data-wa-badge]');
            var number = panel.querySelector('[data-wa-number]');
            var refreshButton = panel.querySelector('[data-wa-refresh]');

            var labels = {
                connected: 'Terhubung',
                pending: 'Menunggu pindai QR',
                connecting: 'Menghubungkan…',
                initializing: 'Menyiapkan QR…',
                disconnected: 'Belum terhubung',
                error: 'Gagal terhubung'
            };

            var tones = {
                connected: 'badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30',
                pending: 'badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30',
                connecting: 'badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30',
                initializing: 'badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30',
                error: 'badge bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 ring-rose-600/20 dark:ring-rose-500/30',
                disconnected: 'badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700'
            };

            function paint(status, phone) {
                if (badge) {
                    badge.className = tones[status] || tones.disconnected;
                    badge.textContent = labels[status] || status;
                }

                if (number) {
                    number.textContent = phone ? '+' + phone : '—';
                }
            }

            function showQr(dataUrl, text) {
                if (image && dataUrl) {
                    image.src = dataUrl;
                    image.classList.remove('hidden');
                }

                if (message && text) {
                    message.textContent = text;
                }
            }

            function hideQr(text) {
                if (image) {
                    image.removeAttribute('src');
                    image.classList.add('hidden');
                }

                if (message && text) {
                    message.textContent = text;
                }
            }

            function getJson(url) {
                return fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                }).then(function (response) {
                    return response.json();
                });
            }

            function poll() {
                return getJson(statusUrl).then(function (state) {
                    paint(state.status, state.phone_number);

                    if (state.status === 'connected') {
                        hideQr('Nomor sudah tertaut. Tautan reset password siap dikirim lewat WhatsApp.');
                        return;
                    }

                    return getJson(qrUrl).then(function (qr) {
                        paint(qr.status, qr.phone_number);

                        if (qr.qr) {
                            showQr(qr.qr, qr.message);
                        } else {
                            hideQr(qr.message);
                        }
                    });
                }).catch(function () {
                    paint('error', null);
                    hideQr('Tidak dapat memuat status gateway. Periksa base URL pada pengaturan.');
                });
            }

            if (refreshButton) {
                refreshButton.addEventListener('click', poll);
            }

            poll();
            setInterval(poll, 6000);
        })();
    </script>
@endpush
