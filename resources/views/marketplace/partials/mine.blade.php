<div class="row g-4">
    <div class="col-xl-8">
        @if ($mine->isEmpty())
            <div class="empty">
                <span class="ic"><x-icon name="tag" class="i i-lg" /></span>
                <h3>You have no active listings</h3>
                <p>Open a card in your vault and choose "List for sale".</p>
                <a href="{{ route('vault.index') }}" class="btn btn-primary">Go to my vault</a>
            </div>
        @else
            <div class="row row-cols-2 row-cols-md-3 g-3">
                @foreach ($mine as $myListing)
                    <div class="col">
                        <div class="tile listing">
                            <a class="tile-media" href="{{ route('vault.show', $myListing->vault_item_id) }}"><x-card-visual :item="$myListing->vaultItem" /></a>
                            <div class="tile-body">
                                <div class="tile-name">{{ $myListing->vaultItem->card->name }}</div>
                                <div class="tile-meta">{{ $myListing->vaultItem->grade_text }}, listed {{ $myListing->created_at->diffForHumans() }}</div>
                                <div class="price-line">
                                    <span class="num">{{ Format::money($myListing->price, $myListing->price < 100 ? 2 : 0) }}</span>
                                    @if ($myListing->open_offers)
                                        <a class="pill pill-gold" href="{{ route('marketplace.index', ['tab' => 'offers']) }}">{{ $myListing->open_offers }} {{ Str::plural('offer', $myListing->open_offers) }}</a>
                                    @endif
                                </div>
                                <form class="price-edit" method="POST" action="{{ route('listings.update', $myListing) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">$</span>
                                        <input class="form-control" type="number" name="price" min="1" max="1000000" step="0.01" value="{{ number_format($myListing->price, 2, '.', '') }}" required aria-label="New price for {{ $myListing->vaultItem->card->name }}">
                                        <button class="btn btn-outline-secondary btn-sm">Update</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('listings.destroy', $myListing) }}" data-confirm="{{ $myListing->vaultItem->card->name }} goes back to being private in your vault. Open offers will be declined." data-confirm-title="Cancel this listing?" data-confirm-ok="Cancel listing">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-quiet btn-sm w-100 mt-2">Cancel listing</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
    <div class="col-xl-4 d-grid gap-4 align-content-start">
        @foreach (['Sold' => [$sold, 'buyer', 'To', 'Nothing sold yet'], 'Bought' => [$bought, 'seller', 'From', 'Cards you buy show up here']] as $heading => [$deals, $who, $word, $none])
            <div class="panel">
                <div class="panel-h"><h3>{{ $heading }}</h3><span class="act">Last 10</span></div>
                @forelse ($deals as $deal)
                    <div class="sale-row">
                        <x-card-visual :item="$deal->vaultItem" size="v-xs" />
                        <div class="min-w-0">
                            <b class="text-truncate">{{ $deal->vaultItem->card->name }}</b>
                            <small>{{ $word }} {{ $deal->$who?->name ?? 'a collector' }}, {{ $deal->sold_at?->format('M j, Y') }}</small>
                        </div>
                        <span class="num">{{ Format::money($deal->sold_price ?? $deal->price, 0) }}</span>
                    </div>
                @empty
                    <p class="text-mist mb-0 fs-14">{{ $none }}</p>
                @endforelse
            </div>
        @endforeach
    </div>
</div>
