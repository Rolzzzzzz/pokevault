@props(['grader' => null, 'grade' => null, 'condition' => 'NM'])
@if ($grader)
    <span {{ $attributes->merge(['class' => 'gbadge']) }} style="--g: var(--{{ strtolower($grader) }})"><b>{{ $grader }}</b><span>{{ \App\Support\Grading::fmt($grade) }}</span></span>
@else
    <span {{ $attributes->merge(['class' => 'gbadge']) }} style="--g: var(--raw)"><b>RAW</b><span>{{ $condition ?: 'NM' }}</span></span>
@endif
