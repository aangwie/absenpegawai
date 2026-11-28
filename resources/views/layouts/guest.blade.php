<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'Masuk') · {{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Absen">
    <script>
        // Terapkan tema sebelum render agar tidak ada kedipan putih.
        (function () {
            try {
                var theme = localStorage.getItem('absen.theme') || 'system';
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = theme === 'dark' || (theme === 'system' && prefersDark);

                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (error) {
                // localStorage bisa diblokir pada mode privat.
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-gradient min-h-full">
    {{-- Aksen cahaya lembut agar gradasi terasa hidup di kedua mode. --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -left-24 -top-32 size-[26rem] rounded-full bg-brand-300/45 blur-3xl dark:bg-brand-500/15"></div>
        <div class="absolute -bottom-40 -right-24 size-[30rem] rounded-full bg-indigo-300/40 blur-3xl dark:bg-indigo-500/15"></div>
        <div class="absolute left-1/2 top-1/3 size-72 -translate-x-1/2 rounded-full bg-white/70 blur-3xl dark:bg-brand-400/10"></div>
    </div>

    <div class="relative flex min-h-dvh flex-col lg:flex-row">
        <div class="auth-panel relative hidden flex-1 overflow-hidden p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="absolute -right-24 -top-24 size-96 rounded-full bg-brand-500/40 blur-3xl dark:bg-brand-500/20"></div>
            <div class="absolute -bottom-32 -left-16 size-96 rounded-full bg-brand-900/60 blur-3xl dark:bg-indigo-900/40"></div>

            <div class="relative">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25">
                        <x-icon name="clock" class="size-6" />
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight">Absen Pegawai</p>
                        <p class="text-sm text-brand-200">Kehadiran &amp; penggajian dalam satu aplikasi</p>
                    </div>
                </div>

                <h1 class="mt-16 max-w-md text-4xl font-bold leading-tight tracking-tight">
                    Absen dari mana saja,<br>langsung dari HP Anda.
                </h1>
                <p class="mt-4 max-w-md text-brand-100">
                    Catat jam masuk dan pulang dengan foto, pantau jam kerja 6 hari terakhir, ajukan lembur hari Minggu, dan lihat estimasi gaji bulanan.
                </p>
            </div>

            <div class="relative grid max-w-lg gap-3 sm:grid-cols-2">
                @foreach ([
                    ['icon' => 'camera', 'title' => 'Foto saat absen', 'desc' => 'Bukti kehadiran masuk & pulang'],
                    ['icon' => 'clock', 'title' => 'Lembur terkontrol', 'desc' => 'Diajukan & disetujui admin'],
                    ['icon' => 'calendar', 'title' => 'Minggu terkontrol', 'desc' => 'Masuk Minggu butuh persetujuan'],
                    ['icon' => 'cash', 'title' => 'Rekap gaji', 'desc' => 'Otomatis dari jam kerja'],
                ] as $feature)
                    <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                        <x-icon :name="$feature['icon']" class="size-5 text-brand-200" />
                        <p class="mt-2 text-sm font-semibold">{{ $feature['title'] }}</p>
                        <p class="text-xs text-brand-200">{{ $feature['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-4 flex justify-end">
                    <button
                        type="button"
                        data-theme-toggle
                        class="btn-secondary !p-2"
                        aria-pressed="false"
                        aria-label="Aktifkan mode gelap"
                        title="Mode gelap"
                    >
                        <x-icon name="sun" class="size-4" data-theme-icon="sun" />
                        <x-icon name="moon" class="hidden size-4" data-theme-icon="moon" />
                    </button>
                </div>

                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/25">
                        <x-icon name="clock" class="size-6" />
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-100">Absen Pegawai</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Kehadiran &amp; penggajian</p>
                    </div>
                </div>

                @yield('content')

                <p class="mt-6 text-center text-xs text-slate-400 dark:text-slate-500">© {{ date('Y') }} {{ config('app.name') }}</p>
            </div>
        </div>
    </div>
</body>
</html>
