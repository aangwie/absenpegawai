@props([
    'name' => 'password',
    'id' => null,
    'label' => 'Password',
    'placeholder' => '••••••••',
    'autocomplete' => 'current-password',
    'required' => true,
    'value' => '',
    'hint' => null,
])

@php
    $fieldId = $id ?? $name;
@endphp

<div>
    <label for="{{ $fieldId }}" class="label">{{ $label }}</label>

    <div class="relative">
        <input
            id="{{ $fieldId }}"
            name="{{ $name }}"
            type="password"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}"
            autocomplete="{{ $autocomplete }}"
            class="input pr-11"
            data-password-input
            @required($required)
        >

        <button
            type="button"
            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-brand-500 transition hover:bg-brand-50 hover:text-brand-700 focus:outline-none focus-visible:bg-brand-50 focus-visible:text-brand-700 dark:text-brand-300 dark:hover:bg-brand-500/10 dark:hover:text-brand-200 dark:focus-visible:bg-brand-500/10"
            data-password-toggle
            data-target="{{ $fieldId }}"
            aria-controls="{{ $fieldId }}"
            aria-label="Tampilkan password"
            aria-pressed="false"
            title="Tampilkan password"
        >
            <x-icon name="eye" class="size-5" data-icon="show" />
            <x-icon name="eye-slash" class="hidden size-5" data-icon="hide" />
        </button>
    </div>

    @if ($hint)
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
