@extends('layouts.app')

@section('title', 'Dokumentasi')

@section('content')
    @php
        // Label kelompok tiap menu (Panel Admin / Portal Pegawai) untuk badge judul.
        $menuGroupLabels = collect($menuGroups)
            ->flatMap(fn ($menus, $label) => collect($menus)->mapWithKeys(fn ($menu) => [$menu['slug'] => $label]))
            ->all();
        $activeGroupLabel = $menuGroupLabels[$activeMenu['slug']] ?? '';
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Dokumentasi menu</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Panduan fungsi setiap menu dan korelasinya dengan menu lain — manual book panel admin.</p>
        </div>
        <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">
            <x-icon name="shield-check" class="size-3.5" />
            Hanya admin
        </span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[17rem_1fr] lg:items-start">
        {{-- Tab menu di sisi kiri, tersusun ke bawah. --}}
        <nav aria-label="Daftar menu dokumentasi" class="card card-soft-violet overflow-hidden lg:sticky lg:top-24">
            <div data-doc-tabs class="max-h-72 overflow-y-auto p-3 lg:max-h-[calc(100dvh-9rem)]">
                @foreach ($menuGroups as $groupLabel => $menus)
                    <p class="px-3 pb-1.5 pt-3 text-[11px] font-semibold uppercase tracking-wider text-brand-700/60 first:pt-1 dark:text-slate-500">{{ $groupLabel }}</p>
                    <ul class="space-y-1">
                        @foreach ($menus as $menu)
                            @php $isActive = $menu['slug'] === $activeMenu['slug']; @endphp
                            <li>
                                <a href="{{ route('admin.dokumentasi.index', ['menu' => $menu['slug']]) }}#panel-dokumentasi"
                                   data-doc-tab="{{ $menu['slug'] }}"
                                   @if ($isActive) aria-current="page" @endif
                                   class="nav-link !gap-2.5 !py-2 {{ $isActive ? 'nav-link-active ring-1 ring-brand-200/70 dark:ring-brand-500/30' : '' }}">
                                    <x-icon :name="$menu['icon']" class="size-4 shrink-0" />
                                    <span class="truncate">{{ $menu['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </nav>

        {{-- Panel isi menu yang dipilih. --}}
        <section id="panel-dokumentasi" aria-label="Dokumentasi menu terpilih" class="min-w-0 space-y-6">
            <div class="card {{ $activeMenu['tone'] }} card-body" data-doc-panel="{{ $activeMenu['slug'] }}">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="stat-icon bg-white text-brand-600 shadow-sm dark:bg-white/10 dark:text-brand-300">
                            <x-icon :name="$activeMenu['icon']" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $activeMenu['label'] }}</h2>
                                <span class="badge bg-white/80 text-slate-600 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-700">{{ $activeGroupLabel }}</span>
                            </div>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $activeMenu['summary'] }}</p>
                        </div>
                    </div>

                    @if (! empty($activeMenu['route']))
                        <a href="{{ route($activeMenu['route']) }}" class="btn-secondary !px-3 !py-2 text-xs">
                            <x-icon name="arrow-right" class="size-3.5" />
                            Buka menu
                        </a>
                    @endif
                </div>
            </div>

            <div class="card card-soft-emerald card-body">
                <div class="flex items-center gap-2">
                    <x-icon name="sparkles" class="size-4 text-emerald-600 dark:text-emerald-400" />
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Fungsi menu</h3>
                </div>
                <ul class="mt-4 space-y-3">
                    @foreach ($activeMenu['functions'] as $function)
                        <li class="flex gap-3">
                            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                <x-icon name="check" class="size-3" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $function['title'] }}</p>
                                <p class="mt-0.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $function['description'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if (! empty($activeMenu['notes']))
                <div class="card card-soft-amber card-body">
                    <div class="flex items-center gap-2">
                        <x-icon name="warning" class="size-4 text-amber-600 dark:text-amber-400" />
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Catatan &amp; aturan</h3>
                    </div>
                    <ul class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        @foreach ($activeMenu['notes'] as $note)
                            <li class="flex gap-2">
                                <x-icon name="warning" class="mt-0.5 size-3.5 shrink-0 text-amber-500 dark:text-amber-400" />
                                <span>{{ $note }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card card-soft-indigo card-body">
                <div class="flex items-center gap-2">
                    <x-icon name="arrow-path" class="size-4 text-indigo-600 dark:text-indigo-400" />
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Korelasi dengan menu lain</h3>
                </div>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Alur data yang menghubungkan {{ $activeMenu['label'] }} dengan menu lainnya.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($activeMenu['related'] as $related)
                        @php $targetMenu = $menuIndex[$related['slug']] ?? null; @endphp
                        <div class="flex flex-col rounded-2xl border border-slate-200 bg-white/80 p-4 dark:border-slate-800 dark:bg-slate-800/50">
                            <div class="flex items-center gap-2">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                    <x-icon :name="$targetMenu['icon'] ?? 'document'" class="size-4" />
                                </span>
                                <p class="min-w-0 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $related['label'] }}</p>
                            </div>
                            <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">{{ $related['description'] }}</p>
                            @if ($targetMenu !== null)
                                <a href="{{ route('admin.dokumentasi.index', ['menu' => $targetMenu['slug']]) }}#panel-dokumentasi"
                                   class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:underline dark:text-brand-300">
                                    Lihat dokumentasi {{ $targetMenu['label'] }}
                                    <x-icon name="chevron-right" class="size-3.5" />
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
@endsection
