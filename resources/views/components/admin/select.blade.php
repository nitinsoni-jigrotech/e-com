@props([
    'label' => null,
    'name',
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'required' => false,
])

@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name));
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $currentValue = old($errorKey, $selected);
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

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-primary focus:ring-primary',
        ]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @if (! empty($options))
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $currentValue === (string) $optionValue)>
                    {{ $optionLabel }}
                </option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    @error($errorKey)
        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
