@php
    $sorts = ['newest' => 'Newest first', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'];
    $maxes = ['50' => 'Under $50', '250' => 'Under $250', '1000' => 'Under $1,000'];
    $matches = $wishlist->filter(fn ($w) => $w->matches->isNotEmpty());
@endphp

{{-- Filters --}}
<div class="filters mt-0">
    @foreach (['' => 'All grades', 'psa' => 'PSA', 'bgs' => 'BGS', 'cgc' => 'CGC', 'raw' => 'Raw'] as $key => $lbl)
        <a href="{{ request()->fullUrlWithQuery(['grader' => $key ?: null, 'page' => null, 'listing' => null]) }}" @class(['chip', 'active' => (string) request('grader') === (string) $key])>{{ $lbl }}</a>
    @endforeach
    <span class="sep"></span>
    <x-filter-menu param="max" icon="dollar" label="Any price" all="Any price" :options="$maxes" />
    <x-filter-menu param="set" icon="layers" label="Set" all="All sets" :options="$sets->pluck('name', 'slug')->all()" />
    <div class="right"><x-filter-menu param="sort" icon="sort" :label="$sorts['newest']" :options="$sorts" :current="$sort" end /></div>
</div>

@if (request('q'))
    <p class="text-mist fs-14">Results for "{{ request('q') }}". <a href="{{ request()->fullUrlWithQuery(['q' => null, 'listing' => null]) }}">Clear search</a></p>
@endif

<div class="row g-4">
    <div class="col-xl-8">
        {{-- Listed vault cards --}}
        @if ($listings->isEmpty())
            <div class="empty">
                <span class="ic"><x-icon name="store" class="i i-lg" /></span>
                <h3>No listings match</h3>
                <p>Try another grader or price, or add the card to your wishlist to hear when it's listed.</p>
                <a href="{{ route('marketplace.index') }}" class="btn btn-outline-secondary">Clear filters</a>
            </div>
        @else
            <div class="row row-cols-2 row-cols-md-3 g-3">
                @foreach ($listings as $listing)
                    <div class="col"><x-listing-tile :listing="$listing" :selected="$selected && $selected->id == $listing->id" :wished="$wishedCards->contains($listing->vaultItem->card_id)" /></div>
                @endforeach
            </div>
            <div class="mt-4">{{ $listings->links() }}</div>
        @endif

        {{-- Trade offers & wishlist preview --}}
        @auth
        <div class="panel mt-4">
            <div class="panel-h">
                <h3>Trade offers for you</h3>
                <a class="act" href="{{ route('marketplace.index', ['tab' => 'offers']) }}">See all {{ $incoming->count() }}<x-icon name="chevron-right" class="i i-sm" /></a>
            </div>
            @forelse ($incoming->take(2) as $offer)
                @include('marketplace.partials.offer-card', ['offer' => $offer, 'direction' => 'in'])
            @empty
                <p class="text-mist mb-0 fs-14">No open offers right now. List a card from your vault to start getting offers.</p>
            @endforelse
        </div>

        <div class="panel mt-4">
            <div class="panel-h">
                <h3>Wishlist matches</h3>
                <a class="act" href="{{ route('marketplace.index', ['tab' => 'wishlist']) }}">Edit wishlist<x-icon name="chevron-right" class="i i-sm" /></a>
            </div>
            @if ($matches->isEmpty())
                <p class="text-mist mb-0 fs-14">None of your wishlist cards are listed under your price yet.</p>
            @else
                @foreach ($matches->take(3) as $wish)
                    @php($best = $wish->matches->first())
                    <div class="wish">
                        <x-card-visual :item="$best->vaultItem" size="v-sm" />
                        <div class="min-w-0">
                            <b>{{ $wish->card->name }}{{ $wish->grade_key ? ', '.($wish->grade_key === 'RAW' ? 'Raw' : $wish->grade_key) : '' }}</b>
                            <small>Your price: {{ $wish->max_price ? 'under '.Format::money($wish->max_price, 0) : 'any' }}</small>
                            <div><span class="pill pill-gain mt-1">Listed under your price</span></div>
                        </div>
                        <div class="end">
                            <span class="num">{{ Format::money($best->price, $best->price < 100 ? 2 : 0) }}</span>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('marketplace.index', ['listing' => $best->id]) }}#price-check">View</a>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
        @endauth
    </div>

    <div class="col-xl-4">
        @include('marketplace.partials.price-check')
    </div>
</div>
