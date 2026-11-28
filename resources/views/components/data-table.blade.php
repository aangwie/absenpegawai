@props([
    'paginator',
    'action' => null,
    'search' => '',
    'searchPlaceholder' => 'Cari data...',
    'searchable' => true,
    'perPage' => 10,
    'preserve' => [],
    'title' => null,
    'subtitle' => null,
    'emptyMessage' => 'Tidak ada data yang cocok dengan pencarian.',
    'cardClass' => 'card-soft-sky',
])

@php
    $action = $action ?? url()->current();
    $preserve = is_array($preserve) ? array_filter($preserve, fn ($value) => filled($value)) : [];
    $perPageOptions = [10, 25, 50, 100];
    $perPageChoices = collect($perPageOptions)
        ->mapWithKeys(fn (int $option) => [(string) $option => $option.' baris'])
        ->all();
@endphp

<div {{ $attributes->merge(['class' => 'card '.$cardClass.' overflow-hidden']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 px-5 py-4">
            <div>
                @if ($title)
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif

    <form method="GET" action="{{ $action }}" class="border-b border-slate-100 dark:border-slate-800 px-4 py-4 sm:px-5" data-datatable-toolbar>
        <div class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-end">
                @if ($searchable)
                    <div class="flex-1">
                        <label for="datatable-search" class="label">Pencarian</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                            <input id="datatable-search" name="search" type="search" value="{{ $search }}" placeholder="{{ $searchPlaceholder }}" autocomplete="off" class="input pl-9">
                        </div>
                    </div>
                @endif

                {{ $filters ?? '' }}
            </div>

            <div class="flex items-end gap-2">
                <div class="w-32">
                    <x-searchable-select
                        name="per_page"
                        :options="$perPageChoices"
                        :selected="$perPage"
                        label="Baris"
                        placeholder="10 baris"
                        search-placeholder="Cari jumlah baris"
                        :auto-submit="true"
                    />
                </div>
                <button type="submit" class="btn-primary">
                    <x-icon name="search" class="size-4" />
                    <span class="hidden sm:inline">Terapkan</span>
                </button>
                <a href="{{ $action }}" class="btn-secondary" title="Reset filter">Reset</a>
            </div>
        </div>

        @foreach ($preserve as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
    </form>

    <div class="overflow-x-auto">
        {{ $slot }}
    </div>

    <div class="flex flex-col gap-3 border-t border-slate-100 dark:border-slate-800 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            @if ($paginator->total() > 0)
                Menampilkan
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-slate-700 dark:text-slate-300">{{ $paginator->lastItem() }}</span>
                dari <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $paginator->total() }}</span> data
            @else
                {{ $emptyMessage }}
            @endif
        </p>

        @if ($paginator->hasPages())
            <div>{{ $paginator->links() }}</div>
        @endif
    </div>
</div>
