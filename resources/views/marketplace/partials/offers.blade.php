<div class="row g-4">
    <div class="col-xl-7">
        <div class="panel mb-4">
            <div class="panel-h"><h3>Offers on your listings</h3><span class="act">{{ $incoming->count() }} open</span></div>
            @forelse ($incoming as $offer)
                @include('marketplace.partials.offer-card', ['offer' => $offer, 'direction' => 'in'])
            @empty
                <p class="text-mist mb-0">No open offers. <a href="{{ route('vault.index') }}">List a card from your vault</a> to start getting offers.</p>
            @endforelse
        </div>
        <div class="panel">
            <div class="panel-h"><h3>Your offers</h3><span class="act">{{ $outgoing->count() }} waiting</span></div>
            @forelse ($outgoing as $offer)
                @include('marketplace.partials.offer-card', ['offer' => $offer, 'direction' => 'out'])
            @empty
                <p class="text-mist mb-0">You haven't made any offers yet. <a href="{{ route('marketplace.index') }}">Browse listings</a> and tap "Make offer".</p>
            @endforelse
        </div>
    </div>
    <div class="col-xl-5">
        <div class="panel">
            <div class="panel-h"><h3>History</h3><span class="act">Last 10</span></div>
            @forelse ($history as $past)
                <div class="sale-row">
                    <x-card-visual :item="$past->listing->vaultItem" size="v-xs" />
                    <div class="min-w-0">
                        <b class="text-truncate">{{ $past->listing->vaultItem->card->name }}</b>
                        <small>
                            {{ (int) $past->buyer_id === (int) auth()->id() ? 'You offered' : $past->buyer->name.' offered' }}
                            {{ Format::money($past->amount, 0) }}{{ $past->trade_item_id ? ' + a card' : '' }}
                        </small>
                    </div>
                    <span class="pill ms-auto {{ ['accepted' => 'pill-gain', 'declined' => 'pill-loss'][$past->status] ?? 'pill-mist' }}">{{ $past->status_label }}</span>
                </div>
            @empty
                <p class="text-mist mb-0 fs-14">Accepted, declined and expired offers show up here.</p>
            @endforelse
        </div>
    </div>
</div>
