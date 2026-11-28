@props([
    'name',
    'options' => [],
    'selected' => null,
    'label' => null,
    'placeholder' => 'Pilih opsi...',
    'searchPlaceholder' => 'Cari...',
    'emptyMessage' => 'Tidak ada hasil',
    'autoSubmit' => false,
    'required' => false,
    'disabled' => false,
    'id' => null,
])

@php
    $selectId = $id ?? 'ss-'.Illuminate\Support\Str::random(8);
    $selectedValue = (string) ($selected ?? '');

    $items = collect($options)->map(function ($option, $value) {
        if (is_array($option)) {
            return [
                'value' => (string) $value,
                'label' => (string) ($option['label'] ?? ''),
                'hint' => $option['hint'] ?? null,
            ];
        }

        return [
            'value' => (string) $value,
            'label' => (string) $option,
            'hint' => null,
        ];
    })->values()->all();

    $current = collect($items)->firstWhere('value', $selectedValue);
@endphp

<div
    {{ $attributes->merge(['class' => 'relative']) }}
    data-searchable-select
    data-auto-submit="{{ $autoSubmit ? '1' : '0' }}"
    data-placeholder="{{ $placeholder }}"
>
    @if ($label)
        <label for="{{ $selectId }}" class="label">{{ $label }}</label>
    @endif

    <button
        type="button"
        id="{{ $selectId }}"
        data-ss-trigger
        class="input flex items-center justify-between gap-2 text-left"
        aria-haspopup="listbox"
        aria-expanded="false"
        @disabled($disabled)
    >
        <span class="truncate {{ $current ? 'text-slate-900 dark:text-slate-100' : 'text-slate-400 dark:text-slate-500' }}" data-ss-label>
            {{ $current['label'] ?? $placeholder }}
        </span>
        <x-icon name="chevron-down" class="size-4 shrink-0 text-slate-400 dark:text-slate-500" />
    </button>

    <input
        type="hidden"
        name="{{ $name }}"
        value="{{ $selectedValue }}"
        data-ss-input
        @if ($required) data-required="1" @endif
    >

    <div
        data-ss-panel
        class="absolute left-0 right-0 z-50 mt-1.5 hidden overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl"
        role="listbox"
        aria-labelledby="{{ $selectId }}"
    >
        <div class="border-b border-slate-100 dark:border-slate-800 p-2">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                <input
                    type="search"
                    data-ss-search
                    class="input !py-2 pl-8 text-sm"
                    placeholder="{{ $searchPlaceholder }}"
                    autocomplete="off"
                >
            </div>
        </div>

        <div class="max-h-60 overflow-y-auto p-1" data-ss-options>
            @foreach ($items as $item)
                @php $isSelected = $item['value'] === $selectedValue; @endphp
                <button
                    type="button"
                    role="option"
                    class="flex w-full items-start gap-2 rounded-lg px-2.5 py-2 text-left text-sm text-slate-700 dark:text-slate-300 transition hover:bg-brand-50 dark:hover:bg-brand-500/10 {{ $isSelected ? 'bg-brand-50/70 dark:bg-brand-500/15 font-semibold text-brand-800 dark:text-brand-200' : '' }}"
                    data-ss-option
                    data-value="{{ $item['value'] }}"
                    data-label="{{ $item['label'] }}"
                    data-hint="{{ $item['hint'] }}"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block truncate">{{ $item['label'] }}</span>
                        @if ($item['hint'])
                            <span class="block truncate text-xs font-normal text-slate-500 dark:text-slate-400">{{ $item['hint'] }}</span>
                        @endif
                    </span>
                    <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600 dark:text-brand-400 {{ $isSelected ? '' : 'hidden' }}" data-ss-check />
                </button>
            @endforeach
        </div>

        <p class="hidden px-3 py-4 text-center text-xs text-slate-500 dark:text-slate-400" data-ss-empty>{{ $emptyMessage }}</p>
    </div>
</div>
