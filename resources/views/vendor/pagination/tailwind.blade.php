@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-400">
                <x-icon name="chevron-left" class="size-3.5" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                <x-icon name="chevron-left" class="size-3.5" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </a>
        @endif

        <div class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-xs font-semibold text-slate-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex min-w-8 items-center justify-center rounded-lg bg-brand-600 px-2.5 py-1.5 text-xs font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex min-w-8 items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>

        <span class="text-xs font-semibold text-slate-500 sm:hidden">Halaman {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                <span class="hidden sm:inline">Berikutnya</span>
                <x-icon name="chevron-right" class="size-3.5" />
            </a>
        @else
            <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-400">
                <span class="hidden sm:inline">Berikutnya</span>
                <x-icon name="chevron-right" class="size-3.5" />
            </span>
        @endif
    </nav>
@endif
