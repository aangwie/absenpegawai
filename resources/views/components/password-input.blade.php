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
            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-slate-400 dark:text-slate-500 transition hover:text-slate-600 focus:outline-none focus-visible:text-brand-600"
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
