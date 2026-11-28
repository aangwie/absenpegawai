<aside
    id="app-sidebar"
    data-sidebar-shell
    class="sidebar-shell fixed inset-y-0 left-0 z-50 flex flex-col border-r border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl shadow-slate-900/5 lg:z-40 lg:shadow-none"
    aria-label="Menu navigasi"
>
    <div class="sidebar-header flex h-16 shrink-0 items-center gap-3 border-b border-slate-100 dark:border-slate-800 px-4">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white shadow-lg shadow-brand-600/25">
            <x-icon name="clock" class="size-6" />
        </span>
        <div class="sidebar-label min-w-0 flex-1">
            <p class="truncate text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100">Absen Pegawai</p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $isAdmin ? 'Panel Administrator' : 'Portal Pegawai' }}</p>
        </div>
        <button type="button" data-sidebar-close class="btn-ghost !p-2 lg:hidden" aria-label="Tutup menu">
            <x-icon name="x-mark" class="size-5" />
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 py-4">
        <p class="sidebar-label px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Menu</p>
        @foreach ($navItems as $item)
            <a
                href="{{ route($item['route']) }}"
                title="{{ $item['label'] }}"
                data-sidebar-link
                class="sidebar-link nav-link {{ request()->routeIs($item['active']) ? 'nav-link-active' : '' }}"
            >
                <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                <span class="sidebar-label truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-slate-100 dark:border-slate-800 p-3">
        <div class="sidebar-label flex items-center gap-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-sm font-bold text-brand-700 dark:text-brand-300">{{ $initials }}</span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $user->name }}</p>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit" title="Keluar" class="sidebar-link nav-link w-full text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-700">
                <x-icon name="logout" class="size-5 shrink-0" />
                <span class="sidebar-label truncate">Keluar</span>
            </button>
        </form>

        <button
            type="button"
            data-sidebar-collapse
            class="sidebar-link nav-link mt-1 hidden w-full justify-center rounded-xl border border-slate-200 dark:border-slate-800 lg:flex"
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
