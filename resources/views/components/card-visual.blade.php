{{-- Graded slab (pure CSS, see .slab in public/css/pokevault.css) or a raw card --}}
@props(['item' => null, 'card' => null, 'grader' => null, 'grade' => null, 'label' => null, 'cert' => null, 'image' => null, 'side' => 'front', 'size' => 'v-md'])
@php
    if ($item) {
        $card = $item->card;
        $grader = $item->grader;
        $grade = $item->grade;
        $label = $item->grade_label;
        $cert = $item->cert_number;
        $image = $side === 'back' ? $item->back_url : $item->front_url;
    }
    $image = $image ?: $card->image_url;
    $cardSet = $card->cardSet;
@endphp
@if ($grader)
    <div {{ $attributes->merge(['class' => 'slab '.$size]) }} style="--g: var(--{{ strtolower($grader) }})">
        <div class="slab-label">
            <div class="slab-l">
                <b class="slab-grader">{{ $grader }}</b>
                <span class="slab-name">{{ $card->name }}</span>
                <span class="slab-set">{{ trim($card->year.' '.$cardSet->name.($card->number ? ' #'.$card->number : '')) }}</span>
                <span class="slab-cert"><i></i>{{ $cert ? 'Cert '.$cert : '' }}</span>
            </div>
            <div class="slab-r">
                <b class="slab-grade">{{ \App\Support\Grading::fmt($grade) }}</b>
                <span class="slab-word">{{ $label ?: \App\Support\Grading::label($grader, $grade) }}</span>
            </div>
        </div>
        <div class="slab-window"><img src="{{ $image }}" alt="{{ $card->name }}" loading="lazy"></div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'rawcard '.$size]) }}>
        <img src="{{ $image }}" alt="{{ $card->name }}" loading="lazy">
    </div>
@endif
