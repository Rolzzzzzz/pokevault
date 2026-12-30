@props(['rarity' => null])
@if ($rarity)
    <img src="{{ asset('images/badges/rarity-'.$rarity.'.svg') }}" alt="{{ \App\Support\Catalog::rarityLabel($rarity) }}" {{ $attributes->merge(['class' => 'badge-img']) }}>
@endif
