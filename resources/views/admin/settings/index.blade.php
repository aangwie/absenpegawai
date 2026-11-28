@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Pengaturan aplikasi</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola update dari GitHub dan utilitas yang dibutuhkan saat deploy ke hosting.</p>
        </div>
        <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">
            <x-icon name="shield-check" class="size-3.5" />
            Hanya admin
        </span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card card-soft-sky card-body">
                <div class="flex items-start gap-3">
                    <span class="stat-icon bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400"><x-icon name="clock" /></span>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Jam absensi pegawai</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Atur rentang waktu absen masuk dan pulang yang berlaku untuk semua pegawai.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.pengaturan.absensi') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="attendance_check_in_start" class="label">Absen masuk mulai</label>
                            <input id="attendance_check_in_start" name="attendance_check_in_start" type="time" class="input" value="{{ old('attendance_check_in_start', $attendanceSchedule['attendance_check_in_start']) }}" required>
                            @error('attendance_check_in_start')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="attendance_check_in_end" class="label">Absen masuk sampai</label>
                            <input id="attendance_check_in_end" name="attendance_check_in_end" type="time" class="input" value="{{ old('attendance_check_in_end', $attendanceSchedule['attendance_check_in_end']) }}" required>
                            @error('attendance_check_in_end')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="attendance_check_out_start" class="label">Absen pulang mulai</label>
                            <input id="attendance_check_out_start" name="attendance_check_out_start" type="time" class="input" value="{{ old('attendance_check_out_start', $attendanceSchedule['attendance_check_out_start']) }}" required>
                            @error('attendance_check_out_start')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="attendance_check_out_end" class="label">Absen pulang sampai</label>
                            <input id="attendance_check_out_end" name="attendance_check_out_end" type="time" class="input" value="{{ old('attendance_check_out_end', $attendanceSchedule['attendance_check_out_end']) }}" required>
                            @error('attendance_check_out_end')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <p class="text-xs text-slate-500 dark:text-slate-400">Absen di luar rentang jam ini akan ditolak. Pastikan jam pulang mencakup waktu lembur yang disetujui.</p>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">
                            <x-icon name="check" class="size-4" />
                            Simpan Jam Absensi
                        </button>
                    </div>
                </form>
            </div>


            <div class="card card-soft-violet card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="stat-icon bg-slate-900 text-white dark:bg-slate-700"><x-icon name="cloud-arrow-down" /></span>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Koneksi GitHub</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Simpan repository, branch, dan personal access token untuk fitur update.</p>
                        </div>
                    </div>
                    @if ($configured)
                        <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Siap digunakan</span>
                    @else
                        <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Belum diatur</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="github_repository" class="label">
                                Repository
                                <span class="badge ml-1 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Otomatis</span>
                            </label>
                            <input id="github_repository" name="github_repository" type="text" class="input" value="{{ old('github_repository', $repository) }}" placeholder="owner/repository">
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sudah terisi otomatis (<span class="font-mono">{{ \App\Services\GithubUpdater::DEFAULT_REPOSITORY }}</span>). Anda cukup mengisi token.</p>
                        </div>
                        <div>
                            <label for="github_branch" class="label">Branch</label>
                            <input id="github_branch" name="github_branch" type="text" class="input" value="{{ old('github_branch', $branch) }}" placeholder="main">
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Branch yang diambil saat update (default <span class="font-mono">main</span>).</p>
                        </div>
                    </div>

                    <div>
                        <label for="github_token" class="label">Personal Access Token</label>
                        <div class="relative">
                            <x-icon name="key" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                            <input id="github_token" name="github_token" type="password" class="input pl-9 font-mono" autocomplete="new-password" placeholder="github_pat_xxxxxxxxxxxxxxxxxxxx">
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Token disimpan terenkripsi. Gunakan fine-grained token dengan izin <strong>Contents: Read and write</strong> pada repository tersebut agar update dan push dapat berjalan.
                            @if ($hasToken)
                                <span class="ml-1 font-semibold text-emerald-700 dark:text-emerald-300">Token sudah tersimpan.</span>
                            @endif
                        </p>
                        @if ($hasToken)
                            <label class="mt-2 flex items-center gap-2 text-xs font-medium text-rose-700 dark:text-rose-300">
                                <input type="checkbox" name="remove_token" value="1" class="size-4 rounded border-slate-300 dark:border-slate-700 text-rose-600 dark:text-rose-400 focus:ring-rose-500">
                                Hapus token yang tersimpan
                            </label>
                        @endif
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">
                            <x-icon name="check" class="size-4" />
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>

            <div class="card card-soft-indigo card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="stat-icon bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400"><x-icon name="refresh" /></span>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Update aplikasi dari GitHub</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Unduh branch terbaru lalu timpa berkas aplikasi di server ini.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.pengaturan.github.test') }}">
                        @csrf
                        <button type="submit" class="btn-secondary !px-3 !py-2 text-xs" @disabled(! $configured)>
                            <x-icon name="shield-check" class="size-4" />
                            Test Koneksi
                        </button>
                    </form>
                </div>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Update terakhir</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $lastUpdateAt ? \Illuminate\Support\Carbon::parse($lastUpdateAt)->translatedFormat('d F Y H:i') : 'Belum pernah' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Commit terakhir</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $lastCommit ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Push terakhir</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $lastPushAt ? \Illuminate\Support\Carbon::parse($lastPushAt)->translatedFormat('d F Y H:i') : 'Belum pernah' }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('admin.pengaturan.github.update') }}" class="mt-4 space-y-3" onsubmit="return confirm('Update aplikasi sekarang? Berkas aplikasi akan ditimpa dengan versi terbaru dari GitHub.')">
                    @csrf

                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Langkah setelah update</p>
                        <div class="mt-2 space-y-2">
                            <label class="flex items-start gap-2 text-sm text-slate-700 dark:text-slate-300">
                                <input type="checkbox" name="run_composer" value="1" class="mt-0.5 size-4 rounded border-slate-300 dark:border-slate-700 text-brand-600 dark:text-brand-400 focus:ring-brand-500">
                                <span>
                                    Jalankan <span class="font-mono text-xs">composer install --no-dev</span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Butuh fungsi <span class="font-mono">proc_open</span> dan Composer di server.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-2 text-sm text-slate-700 dark:text-slate-300">
                                <input type="checkbox" name="run_migrations" value="1" class="mt-0.5 size-4 rounded border-slate-300 dark:border-slate-700 text-brand-600 dark:text-brand-400 focus:ring-brand-500" checked>
                                <span>
                                    Jalankan migrasi database
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Sama dengan <span class="font-mono">php artisan migrate --force</span>.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-2 text-sm text-slate-700 dark:text-slate-300">
                                <input type="checkbox" name="clear_cache" value="1" class="mt-0.5 size-4 rounded border-slate-300 dark:border-slate-700 text-brand-600 dark:text-brand-400 focus:ring-brand-500" checked>
                                <span>
                                    Bersihkan cache setelah update
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Config, route, dan view akan dikompilasi ulang.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-200">
                        <p class="flex items-center gap-1.5 font-semibold"><x-icon name="warning" class="size-4" /> Berkas yang tidak ditimpa</p>
                        <p class="mt-1 font-mono">{{ implode(', ', $excludedPaths) }}</p>
                        <p class="mt-1">Pastikan Anda sudah mem-backup database sebelum melakukan update.</p>
                    </div>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <a href="{{ route('admin.pengaturan.index') }}" class="btn-secondary">Muat Ulang</a>
                        <button type="submit" class="btn-primary" @disabled(! $configured)>
                            <x-icon name="cloud-arrow-down" class="size-4" />
                            Update Sekarang
                        </button>
                    </div>

                    @unless ($configured)
                        <p class="text-right text-xs text-slate-500 dark:text-slate-400">Simpan token GitHub terlebih dahulu untuk mengaktifkan tombol update.</p>
                    @endunless
                </form>

            </div>

            <div class="card card-soft-emerald card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="stat-icon bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><x-icon name="cloud-arrow-down" class="rotate-180" /></span>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Push perubahan ke GitHub</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Commit semua perubahan lokal lalu kirim ke <span class="font-mono">{{ $git['remote'] }}</span>.</p>
                        </div>
                    </div>
                    @if ($git['changes'] > 0)
                        <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">{{ $git['changes'] }} berkas berubah</span>
                    @else
                        <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">Tidak ada perubahan</span>
                    @endif
                </div>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Branch tujuan</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $git['branch'] }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Commit lokal terakhir</dt>
                        <dd class="mt-1 truncate font-mono text-sm font-semibold text-slate-900 dark:text-slate-100" title="{{ $git['last_commit'] }}">{{ $git['last_commit'] ?: 'Belum ada commit' }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('admin.pengaturan.github.push') }}" class="mt-4 space-y-3" onsubmit="return confirm('Commit dan push semua perubahan lokal ke GitHub sekarang?')">
                    @csrf

                    <div>
                        <label for="commit_message" class="label">Pesan commit</label>
                        <input id="commit_message" name="commit_message" type="text" class="input" maxlength="200" placeholder="Update aplikasi {{ now()->format('d/m/Y H:i') }}">
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Kosongkan untuk memakai pesan otomatis. Semua perubahan akan di-commit dengan <span class="font-mono">git add -A</span>.</p>
                    </div>

                    <div class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-200">
                        <p class="flex items-center gap-1.5 font-semibold"><x-icon name="warning" class="size-4" /> Perizinan token</p>
                        <p class="mt-1">Push membutuhkan token dengan izin <strong>Contents: Read and write</strong>. Token hanya dipakai saat perintah push berjalan dan tidak ditulis ke log.</p>
                        @unless ($git['available'])
                            <p class="mt-1 font-semibold">Fungsi <span class="font-mono">proc_open</span> nonaktif, push tidak dapat dijalankan di server ini.</p>
                        @endunless
                    </div>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <a href="{{ route('admin.pengaturan.index') }}" class="btn-secondary">Muat Ulang</a>
                        <button type="submit" class="btn-primary" @disabled(! $configured || ! $git['available'])>
                            <x-icon name="cloud-arrow-down" class="size-4 rotate-180" />
                            Commit &amp; Push
                        </button>
                    </div>

                    @unless ($configured)
                        <p class="text-right text-xs text-slate-500 dark:text-slate-400">Simpan token GitHub terlebih dahulu untuk mengaktifkan tombol push.</p>
                    @endunless
                </form>
            </div>

            <div class="card card-soft-amber card-body">
                <div class="flex items-start gap-3">
                    <span class="stat-icon bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300"><x-icon name="terminal" /></span>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Alat hosting</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Perintah yang biasanya dijalankan manual lewat terminal saat deploy.</p>
                    </div>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="flex flex-col rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                        <span class="stat-icon size-9 !rounded-lg bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400"><x-icon name="circle-stack" class="size-4" /></span>
                        <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Migrasi database</p>
                        <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">php artisan migrate --force</p>
                        <form method="POST" action="{{ route('admin.pengaturan.migrate') }}" class="mt-auto pt-3" onsubmit="return confirm('Jalankan migrasi database sekarang?')">
                            @csrf
                            <button type="submit" class="btn-primary w-full !py-2 text-xs">
                                <x-icon name="circle-stack" class="size-4" />
                                Jalankan
                            </button>
                        </form>
                    </div>

                    <div class="flex flex-col rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                        <span class="stat-icon size-9 !rounded-lg bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400"><x-icon name="refresh" class="size-4" /></span>
                        <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Clear cache</p>
                        <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">php artisan optimize:clear</p>
                        <form method="POST" action="{{ route('admin.pengaturan.cache') }}" class="mt-auto pt-3" onsubmit="return confirm('Bersihkan semua cache aplikasi sekarang?')">
                            @csrf
                            <button type="submit" class="btn-secondary w-full !py-2 text-xs">
                                <x-icon name="refresh" class="size-4" />
                                Bersihkan
                            </button>
                        </form>
                    </div>

                    <div class="flex flex-col rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                        <span class="stat-icon size-9 !rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><x-icon name="link" class="size-4" /></span>
                        <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Symlink storage</p>
                        <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">php artisan storage:link</p>
                        <p class="mt-2">
                            @if ($system['storage_link'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Sudah aktif</span>
                            @else
                                <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Belum dibuat</span>
                            @endif
                        </p>
                        <form method="POST" action="{{ route('admin.pengaturan.symlink') }}" class="mt-auto pt-3" onsubmit="return confirm('Buat / perbarui symlink public/storage sekarang?')">
                            @csrf
                            <button type="submit" class="btn-secondary w-full !py-2 text-xs">
                                <x-icon name="link" class="size-4" />
                                Buat Symlink
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card card-soft-violet overflow-hidden" data-update-terminal data-log-url="{{ route('admin.pengaturan.log') }}" data-empty-text="Belum ada log. Jalankan update, migrasi, atau push untuk melihat hasilnya di sini.">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 px-5 py-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex items-center gap-1">
                            <span class="size-2.5 rounded-full bg-rose-400"></span>
                            <span class="size-2.5 rounded-full bg-amber-400"></span>
                            <span class="size-2.5 rounded-full bg-emerald-400"></span>
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Terminal log update</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Riwayat update, push, dan perintah artisan terbaru.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                            <input type="checkbox" data-terminal-auto class="size-3.5 rounded border-slate-300 dark:border-slate-700 text-brand-600 dark:text-brand-400 focus:ring-brand-500" checked>
                            Auto
                        </label>
                        <button type="button" data-terminal-refresh class="btn-secondary !px-2.5 !py-1.5 text-xs">
                            <x-icon name="refresh" class="size-3.5" />
                            Segarkan
                        </button>
                        <form method="POST" action="{{ route('admin.pengaturan.log.clear') }}" onsubmit="return confirm('Bersihkan seluruh log terminal?')">
                            @csrf
                            <button type="submit" class="btn-secondary !px-2.5 !py-1.5 text-xs text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-700">
                                <x-icon name="trash" class="size-3.5" />
                                Bersihkan
                            </button>
                        </form>
                    </div>
                </div>
                <pre data-terminal-output class="max-h-80 min-h-40 overflow-auto whitespace-pre-wrap break-words bg-slate-950 p-4 font-mono text-[11.5px] leading-relaxed text-emerald-300">{{ $log !== '' ? $log : 'Belum ada log. Jalankan update, migrasi, atau push untuk melihat hasilnya di sini.' }}</pre>
                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-900 px-4 py-2 text-[11px] text-slate-400 dark:text-slate-500">
                    <span class="truncate font-mono">{{ $logPath }}</span>
                    <span data-terminal-updated>{{ $logUpdatedAt ? 'Diperbarui '.\Illuminate\Support\Carbon::parse($logUpdatedAt)->translatedFormat('d M Y H:i:s') : 'Belum ada log' }}</span>
                </div>
            </div>


        </div>

        <div class="space-y-6">
            <div class="card card-soft-emerald card-body">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Status sistem</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">PHP</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ $system['php'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Laravel</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ $system['laravel'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Environment</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ $system['environment'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Timezone</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ $system['timezone'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800 pt-2">
                        <dt class="text-slate-500 dark:text-slate-400">Ekstensi ZIP</dt>
                        <dd>
                            @if ($system['zip'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Tersedia</span>
                            @else
                                <span class="badge bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 ring-rose-600/20 dark:ring-rose-500/30">Tidak ada</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Ekstensi fileinfo</dt>
                        <dd>
                            @if ($system['fileinfo'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Aktif</span>
                            @else
                                <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Fallback</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Fungsi proc_open</dt>
                        <dd>
                            @if ($system['process'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Aktif</span>
                            @else
                                <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">Nonaktif</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Git</dt>
                        <dd>
                            @if ($git['installed'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Terpasang</span>
                            @else
                                <span class="badge bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 ring-rose-600/20 dark:ring-rose-500/30">Tidak terdeteksi</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Perubahan lokal</dt>
                        <dd>
                            @if ($git['changes'] > 0)
                                <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">{{ $git['changes'] }} berkas</span>
                            @else
                                <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">Bersih</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Folder aplikasi</dt>
                        <dd>
                            @if ($system['base_writable'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Writable</span>
                            @else
                                <span class="badge bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 ring-rose-600/20 dark:ring-rose-500/30">Read-only</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Folder storage</dt>
                        <dd>
                            @if ($system['storage_writable'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Writable</span>
                            @else
                                <span class="badge bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 ring-rose-600/20 dark:ring-rose-500/30">Read-only</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Symlink storage</dt>
                        <dd>
                            @if ($system['storage_link'])
                                <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Ada</span>
                            @else
                                <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">Belum</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/60 p-4 text-xs text-slate-500 dark:text-slate-400">
                <p class="font-semibold text-slate-700 dark:text-slate-300">Cara membuat token GitHub</p>
                <ol class="mt-1 list-inside list-decimal space-y-1">
                    <li>Buka GitHub → Settings → Developer settings → Personal access tokens → Fine-grained tokens.</li>
                    <li>Pilih repository aplikasi ini, lalu aktifkan izin <strong>Contents: Read and write</strong> (dibutuhkan untuk update dan push).</li>
                    <li>Generate token, salin nilai <span class="font-mono">github_pat_...</span>, lalu tempel di form di samping.</li>
                </ol>
            </div>

            <div class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4 text-xs text-amber-800 dark:text-amber-200">
                <p class="flex items-center gap-1.5 font-semibold"><x-icon name="warning" class="size-4" /> Catatan keamanan</p>
                <p class="mt-1">Token disimpan terenkripsi dengan APP_KEY. Jika APP_KEY berubah, token perlu diisi ulang. Jangan bagikan akses halaman ini kepada pengguna selain admin.</p>
            </div>
        </div>

    </div>
@endsection
