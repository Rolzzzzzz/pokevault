@props(['listing', 'selected' => false, 'wished' => false])
@php($item = $listing->vaultItem)
@php($name = $item->card->name)
<div @class(['tile listing', 'sel' => $selected])>
    <a class="tile-media" href="{{ request()->fullUrlWithQuery(['listing' => $listing->id]) }}#price-check" title="Compare the price with recent sales">
        <x-card-visual :item="$item" />
        @unless ($item->isGraded())
            <x-grade-badge :condition="$item->condition" class="corner" />
        @endunless
    </a>
    <div class="tile-body">
        <div class="d-flex align-items-center gap-2">
            <a class="tile-name flex-grow-1" href="{{ route('prices.show', ['card' => $item->card_id, 'grade' => $item->grade_key]) }}">{{ $name }}</a>
            @auth
                <form method="POST" action="{{ route('wishlist.store') }}">
                    @csrf
                    <input type="hidden" name="stay" value="1">
                    <input type="hidden" name="card_id" value="{{ $item->card_id }}">
                    @if (in_array($item->grade_key, Grading::keys(), true))<input type="hidden" name="grade_key" value="{{ $item->grade_key }}">@endif
                    <input type="hidden" name="max_price" value="{{ $listing->price }}">
                    <button @class(['watch', 'on' => $wished]) title="{{ $wished ? 'On your wishlist' : 'Add to wishlist' }}" aria-label="{{ $wished ? $name.' is on your wishlist' : 'Add '.$name.' to your wishlist' }}"><x-icon name="heart" class="i i-sm" /></button>
                </form>
            @endauth
        </div>
        <div class="tile-meta">{{ $item->grade_text }}, {{ $item->card->tile_meta }}</div>
        <div class="price-line">
            <span class="num">{{ Format::money($listing->price, $listing->price < 100 ? 2 : 0) }}</span>
            {{-- Never show the owner's purchase price here: only the public price guide value --}}
            <small class="text-mist fs-13">{{ $item->guide_price ? 'Guide '.Format::money($item->guide_price, $item->guide_price < 100 ? 2 : 0) : 'No guide price' }}</small>
        </div>
        <a class="seller" href="{{ route('collectors.show', $listing->seller) }}">
            <img class="avatar avatar-sm" src="{{ $listing->seller->avatar_url }}" alt="">
            <b>{{ $listing->seller->name }}</b>
            <span class="sold-n">{{ $listing->seller->sold_count ?? 0 }} sold</span>
        </a>
        @auth
            <div class="tile-btns">
                <form method="POST" action="{{ route('listings.buy', $listing) }}"
                      data-confirm="{{ $name }} ({{ $item->grade_text }}) from {{ $listing->seller->name }} for {{ Format::money($listing->price) }}. The card moves to your vault right away."
                      data-confirm-title="Buy {{ $name }}?" data-confirm-ok="Buy for {{ Format::money($listing->price) }}">
                    @csrf
                    <button class="btn btn-primary btn-sm w-100">Buy now</button>
                </form>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#offerModal"
                        data-id="{{ $listing->id }}"
                        data-action="{{ route('offers.store', $listing) }}"
                        data-price="{{ $listing->price }}"
                        data-name="{{ $name }}"
                        data-meta="{{ $item->grade_text }}, {{ $item->card->meta }}"
                        data-seller="{{ $listing->seller->name }}"
                        data-avatar="{{ $listing->seller->avatar_url }}"
                        data-image="{{ $item->front_url }}"
                        data-avg="{{ $item->guide_price ? round($item->guide_price, 2) : '' }}">Make offer</button>
            </div>
        @else
            <a class="btn btn-outline-secondary btn-sm w-100 mt-3" href="{{ route('login') }}">Sign in to buy or offer</a>
        @endauth
    </div>
</div>
