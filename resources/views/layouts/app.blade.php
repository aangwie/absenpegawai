@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $employeeNav = [
        ['route' => 'pegawai.dashboard', 'label' => 'Beranda', 'icon' => 'home', 'active' => 'pegawai.dashboard'],
        ['route' => 'pegawai.absensi', 'label' => 'Absensi', 'icon' => 'camera', 'active' => 'pegawai.absensi'],
        ['route' => 'pegawai.lembur', 'label' => 'Lembur', 'icon' => 'clock', 'active' => 'pegawai.lembur'],
        ['route' => 'pegawai.izin', 'label' => 'Ijin', 'icon' => 'document', 'active' => 'pegawai.izin'],
    ];

    $adminNav = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'active' => 'admin.dashboard'],
        ['route' => 'admin.pegawai.index', 'label' => 'Data Pegawai', 'icon' => 'users', 'active' => 'admin.pegawai.*'],
        ['route' => 'admin.absensi.index', 'label' => 'Monitoring Absensi', 'icon' => 'clipboard', 'active' => 'admin.absensi.*'],
        ['route' => 'admin.lembur.index', 'label' => 'Persetujuan Lembur', 'icon' => 'calendar', 'active' => 'admin.lembur.*'],
        ['route' => 'admin.izin.index', 'label' => 'Persetujuan Ijin', 'icon' => 'document', 'active' => 'admin.izin.*'],
        ['route' => 'admin.gaji.index', 'label' => 'Pengaturan Gaji', 'icon' => 'cash', 'active' => 'admin.gaji.*'],
        ['route' => 'admin.payroll.index', 'label' => 'Rekap Gaji', 'icon' => 'chart', 'active' => 'admin.payroll.*'],
        ['route' => 'admin.pengaturan.index', 'label' => 'Pengaturan', 'icon' => 'cog-6-tooth', 'active' => 'admin.pengaturan.*'],
        ['route' => 'admin.whatsapp.index', 'label' => 'WhatsApp', 'icon' => 'chat-bubble-left-right', 'active' => 'admin.whatsapp.*'],
        ['route' => 'admin.users.index', 'label' => 'Manajemen User', 'icon' => 'users', 'active' => 'admin.users.*'],
        ['route' => 'admin.user.index', 'label' => 'User', 'icon' => 'user', 'active' => 'admin.user.*'],
        ['route' => 'admin.dokumentasi.index', 'label' => 'Dokumentasi', 'icon' => 'book-open', 'active' => 'admin.dokumentasi.*'],
    ];

    $navItems = $isAdmin ? $adminNav : $employeeNav;
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Absen">
    <script>
        // Terapkan status sidebar & tema sebelum render agar tidak berkedip.
        (function () {
            try {
                if (localStorage.getItem('absen.sidebar') === 'collapsed') {
                    document.documentElement.dataset.sidebar = 'collapsed';
                }
            } catch (error) {
                // localStorage bisa diblokir pada mode privat.
            }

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
<body class="min-h-full">
    <div id="offline-banner" class="hidden bg-amber-500 px-4 py-2 text-center text-sm font-semibold text-white">
        Anda sedang offline. Sebagian fitur tidak tersedia.
    </div>

    <div class="min-h-dvh">
        <div data-sidebar-overlay class="sidebar-overlay fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm"></div>

        @include('layouts.partials.sidebar')

        <div class="sidebar-main flex min-h-dvh min-w-0 flex-col">

            <header class="sticky top-0 z-30 border-b border-slate-200/70 dark:border-slate-800/70 bg-white/90 dark:bg-slate-900/85 backdrop-blur">
                <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                        <button
                            type="button"
                            data-sidebar-open
                            class="btn-ghost !p-2 lg:hidden"
                            aria-label="Buka menu"
                            aria-controls="app-sidebar"
                            aria-expanded="false"
                        >
                            <x-icon name="bars-3" class="size-5" />
                        </button>

                        <span class="hidden size-9 items-center justify-center rounded-xl bg-brand-600 text-white sm:flex lg:hidden">
                            <x-icon name="clock" class="size-5" />
                        </span>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100 sm:text-base">@yield('title', 'Dashboard')</p>
                            <p class="hidden text-xs text-slate-500 dark:text-slate-400 sm:block">{{ tanggal_indonesia(now(), 'l, j F Y') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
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

                        <button type="button" data-pwa-install class="btn-secondary hidden !px-3 !py-2 text-xs" title="Install aplikasi">
                            <x-icon name="download" class="size-4" />
                            <span class="hidden sm:inline">Install</span>
                        </button>

                        <details class="relative">
                            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 py-1 pl-1 pr-2 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800">
                                <span class="flex size-8 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">{{ $initials }}</span>
                                <span class="hidden text-left sm:block">
                                    <span class="block max-w-32 truncate text-xs font-semibold text-slate-900 dark:text-slate-100">{{ $user->name }}</span>
                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">{{ $isAdmin ? 'Administrator' : ($user->position ?: 'Pegawai') }}</span>
                                </span>
                                <x-icon name="chevron-right" class="size-4 rotate-90 text-slate-400 dark:text-slate-500" />
                            </summary>
                            <div class="absolute right-0 z-50 mt-2 w-60 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-2 shadow-xl">
                                <div class="px-3 py-2">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $user->name }}</p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                                    @if ($user->employee_code)
                                        <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Kode: {{ $user->employee_code }}</p>
                                    @endif
                                </div>
                                @if ($isAdmin)
                                    <a href="{{ route('admin.user.index') }}" class="nav-link">
                                        <x-icon name="user" class="size-5" />
                                        User
                                    </a>
                                @endif
                                <button type="button" data-pwa-install class="nav-link hidden w-full">
                                    <x-icon name="download" class="size-5" />
                                    Install Aplikasi
                                </button>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="nav-link w-full text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-700">
                                        <x-icon name="logout" class="size-5" />
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </details>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-12">
                <div class="mx-auto w-full max-w-6xl space-y-6">
                    @include('layouts.partials.flash')
                    @yield('content')
                </div>
            </main>

        </div>
    </div>

    @if (! $isAdmin)
        <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 dark:border-slate-800 bg-white/95 dark:bg-slate-900/90 pb-safe backdrop-blur lg:hidden">
            <div class="grid grid-cols-3">
                @foreach ($employeeNav as $item)
                    @php $active = request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route']) }}" class="flex flex-col items-center gap-1 px-2 pb-2 pt-2.5 text-[11px] font-semibold {{ $active ? 'text-brand-700 dark:text-brand-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <span class="flex h-7 w-12 items-center justify-center rounded-full {{ $active ? 'bg-brand-100 dark:bg-brand-500/20' : '' }}">
                            <x-icon :name="$item['icon']" class="size-5" />
                        </span>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    {{-- Lightbox foto absensi, tersedia untuk semua role. --}}
    <x-photo-lightbox />

    @stack('scripts')
</body>
</html>
