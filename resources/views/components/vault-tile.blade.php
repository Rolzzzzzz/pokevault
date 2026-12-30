@props(['item'])
<a href="{{ route('vault.show', $item) }}" {{ $attributes->merge(['class' => 'tile']) }}>
    <div class="tile-media">
        <x-card-visual :item="$item" />
        @unless ($item->isGraded())
            <x-grade-badge :condition="$item->condition" class="corner" />
        @endunless
        @if ($item->activeListing)
            <span class="pill pill-gold listed">Listed {{ Format::money($item->activeListing->price, 0) }}</span>
        @endif
    </div>
    <div class="tile-body">
        <div class="tile-name">{{ $item->card->name }}</div>
        <div class="tile-meta">{{ $item->isGraded() ? $item->grade_text.', ' : '' }}{{ $item->card->tile_meta }}</div>
        <div class="tile-foot">
            <span class="num">{{ Format::money($item->market_value) }}</span>
            <x-delta :value="$item->change" />
        </div>
    </div>
</a>
