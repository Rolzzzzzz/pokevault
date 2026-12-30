{{-- Gold area chart drawn as inline SVG (paths built by App\Support\Chart) --}}
@props(['values' => [], 'labels' => [], 'height' => 220, 'ref' => null, 'refLabel' => null, 'axis' => true])
@php
    $c = \App\Support\Chart::make($values, (int) $height, $ref === null ? null : (float) $ref);
    $pad = $axis ? 56 : 0;
    $gid = 'pvg'.substr(md5(uniqid('', true)), 0, 8);
@endphp
<div {{ $attributes->merge(['class' => 'chart']) }}>
    <div class="chart-plot" style="padding-right: {{ $pad }}px">
        <svg viewBox="0 0 {{ $c['width'] }} {{ $c['height'] }}" preserveAspectRatio="none" style="height: {{ $c['height'] }}px" aria-hidden="true">
            <defs>
                <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="0" y2="1">
                    <stop stop-color="#D4AF6A" stop-opacity=".3"/>
                    <stop offset="1" stop-color="#D4AF6A" stop-opacity="0"/>
                </linearGradient>
            </defs>
            @if ($axis)
                @foreach ($c['grid'] as $gy)
                    <line class="chart-grid" x1="0" x2="{{ $c['width'] }}" y1="{{ $gy }}" y2="{{ $gy }}"/>
                @endforeach
            @endif
            @if ($c['refY'] !== null)
                <line class="chart-refline" x1="0" x2="{{ $c['width'] }}" y1="{{ $c['refY'] }}" y2="{{ $c['refY'] }}"/>
            @endif
            <path d="{{ $c['area'] }}" fill="url(#{{ $gid }})"/>
            <path d="{{ $c['line'] }}" class="chart-line"/>
        </svg>
        <span class="chart-dot" style="left: calc((100% - {{ $pad }}px) * {{ $c['dotX'] }} - 7px); top: {{ $c['dotY'] - 7 }}px"></span>
        @if ($c['refY'] !== null && $refLabel)
            <span class="chart-ref" style="top: {{ $c['refY'] }}px">{{ $refLabel }}</span>
        @endif
    </div>
    @if ($axis)
        <div class="chart-y" style="bottom: {{ count($labels) ? 26 : 0 }}px">
            @foreach (\App\Support\Format::ticks($c['ticks']) as $tick)
                <span>{{ $tick }}</span>
            @endforeach
        </div>
    @endif
    @if (count($labels))
        <div class="chart-x" style="padding-right: {{ $pad }}px">
            @foreach ($labels as $lbl)
                <span>{{ $lbl }}</span>
            @endforeach
        </div>
    @endif
</div>
