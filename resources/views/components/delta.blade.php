@props(['value' => 0])
@php($v = (float) $value)
<span {{ $attributes->merge(['class' => 'delta '.($v > 0.05 ? 'up' : ($v < -0.05 ? 'down' : 'flat'))]) }}>
    @if ($v > 0.05)
        <x-icon name="arrow-up" />
    @elseif ($v < -0.05)
        <x-icon name="arrow-down" />
    @endif
    {{ number_format(abs($v), 1) }}%
</span>
