@props([
    'label' => null,
    'name',
    'value' => null,
    'rows' => 4,
    'hint' => null,
    'required' => false,
])

@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name));
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $resolvedValue = old($errorKey, $value);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-slate-700 mb-1">
            {{ $label }}
            @if ($required)
                <span class="text-rose-600">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-primary focus:ring-primary',
        ]) }}
    >{{ $resolvedValue }}</textarea>

    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($errorKey)
        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
