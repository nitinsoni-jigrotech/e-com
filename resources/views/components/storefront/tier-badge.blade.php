@props(['tier'])

@if ($tier)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-white tracking-wide']) }}
          style="background-color: {{ $tier->badge_color }}">
        {{ $tier->badge_label }}
    </span>
@endif
