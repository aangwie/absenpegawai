<aside
    id="app-sidebar"
    data-sidebar-shell
    class="sidebar-shell sidebar-surface fixed inset-y-0 left-0 z-50 flex flex-col border-r border-brand-100/80 shadow-xl shadow-brand-900/5 dark:border-slate-800 lg:z-40 lg:shadow-none"
    aria-label="Menu navigasi"
>
    <div class="sidebar-header flex h-16 shrink-0 items-center gap-3 border-b border-white/70 px-4 dark:border-slate-800">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white shadow-lg shadow-brand-600/25">
            <x-icon name="clock" class="size-6" />
        </span>
        <div class="sidebar-label min-w-0 flex-1">
            <p class="truncate text-sm font-bold tracking-tight text-brand-950 dark:text-slate-100">Absen Pegawai</p>
            <p class="truncate text-xs text-brand-700/70 dark:text-slate-400">{{ $isAdmin ? 'Panel Administrator' : 'Portal Pegawai' }}</p>
        </div>
        <button type="button" data-sidebar-close class="btn-ghost !p-2 lg:hidden" aria-label="Tutup menu">
            <x-icon name="x-mark" class="size-5" />
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 py-4">
        <p class="sidebar-label px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-brand-700/60 dark:text-slate-500">Menu</p>
        @foreach ($navItems as $item)
            @php
                $badgeCount = match ($item['route']) {
                    'admin.lembur.index' => $sidebarPendingOvertime ?? 0,
                    'admin.izin.index' => $sidebarPendingLeave ?? 0,
                    default => 0,
                };
            @endphp
            <a
                href="{{ route($item['route']) }}"
                title="{{ $item['label'] }}"
                data-sidebar-link
                class="sidebar-link nav-link relative {{ request()->routeIs($item['active'])
                    ? 'nav-link-active bg-white text-brand-700 shadow-sm ring-1 ring-brand-200/70 hover:bg-white hover:text-brand-700 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/30 dark:hover:bg-brand-500/15 dark:hover:text-brand-300'
                    : 'text-brand-950/75 hover:bg-white/80 hover:text-brand-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100' }}"
            >
                <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                <span class="sidebar-label truncate">{{ $item['label'] }}</span>
                @if ($badgeCount > 0)
                    <span
                        class="sidebar-badge ml-auto inline-flex min-w-5 shrink-0 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white shadow-sm ring-2 ring-white/80 dark:ring-slate-900"
                        data-notif-badge="{{ $item['route'] }}"
                        aria-label="{{ $badgeCount }} pengajuan menunggu"
                    >{{ $badgeCount > 99 ? '99+' : $badgeCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/70 p-3 dark:border-slate-800">
        <div class="sidebar-label flex items-center gap-3 rounded-xl bg-white/70 p-3 shadow-sm shadow-brand-900/5 dark:bg-slate-800/50 dark:shadow-none">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">{{ $initials }}</span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-brand-950 dark:text-slate-100">{{ $user->name }}</p>
                <p class="truncate text-xs text-brand-700/70 dark:text-slate-400">{{ $user->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit" title="Keluar" class="sidebar-link nav-link w-full text-rose-600 hover:bg-white/80 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-rose-500/10">
                <x-icon name="logout" class="size-5 shrink-0" />
                <span class="sidebar-label truncate">Keluar</span>
            </button>
        </form>

        <button
            type="button"
            data-sidebar-collapse
            class="sidebar-link nav-link mt-1 hidden w-full justify-center rounded-xl border border-white/70 hover:bg-white/80 dark:border-slate-800 dark:hover:bg-slate-800 lg:flex"
            title="Sembunyikan menu"
            aria-label="Sembunyikan menu"
            aria-controls="app-sidebar"
            aria-expanded="true"
        >
            <x-icon name="chevron-double-left" class="size-5 shrink-0" data-icon="collapse" />
            <x-icon name="chevron-double-right" class="hidden size-5 shrink-0" data-icon="expand" />
        </button>
    </div>
</aside>
