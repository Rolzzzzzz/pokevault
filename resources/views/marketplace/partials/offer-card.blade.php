{{-- One trade offer. $direction: "in" (offer on my listing) or "out" (my offer) --}}
@php
    $offerListing = $offer->listing;
    $listedItem = $offerListing->vaultItem;
    $other = $direction === 'in' ? $offer->buyer : $offerListing->seller;
@endphp
<div class="offer">
    <div class="who">
        <img class="avatar" src="{{ $other->avatar_url }}" alt="" style="width:32px;height:32px">
        <div>
            <a class="fw-medium" href="{{ route('collectors.show', $other) }}">{{ $other->name }}</a>
            <small>{{ $direction === 'in' ? 'Wants your '.$listedItem->card->name.', '.$listedItem->grade_text : 'Your offer on '.$listedItem->card->name.', '.$listedItem->grade_text }}</small>
        </div>
        @if ($offer->isExpired())
            <span class="pill pill-loss">Expired</span>
        @elseif ($offer->expires_at)
            <span class="pill {{ now()->diffInHours($offer->expires_at) < 24 ? 'pill-gold' : 'pill-mist' }}">Expires in {{ $offer->expires_at->diffForHumans(null, true) }}</span>
        @endif
    </div>

    <div class="swap">
        <div class="side">
            @if ($offer->tradeItem)
                <x-card-visual :item="$offer->tradeItem" size="v-xs" />
            @endif
            <div class="min-w-0">
                <small>{{ $direction === 'in' ? 'They give' : 'You give' }}</small>
                @if ($offer->tradeItem)
                    <b>{{ $offer->tradeItem->card->name }} {{ $offer->tradeItem->grade_text }}</b>
                @endif
                <span class="num">{{ $offer->tradeItem ? '+ ' : '' }}{{ Format::money($offer->amount, $offer->amount < 100 ? 2 : 0) }} cash</span>
            </div>
        </div>
        <span class="mid"><x-icon name="trade" class="i i-sm" /></span>
        <div class="side">
            <x-card-visual :item="$listedItem" size="v-xs" />
            <div class="min-w-0">
                <small>{{ $direction === 'in' ? 'You give' : 'You get' }}</small>
                <b>{{ $listedItem->card->name }} {{ $listedItem->grade_text }}</b>
                <span class="num">Listed {{ Format::money($offerListing->price, 0) }}</span>
            </div>
        </div>
    </div>

    @if ($offer->message)
        <p class="msg mb-3">{{ $offer->message }}</p>
    @endif

    <div class="btns">
        @if ($direction === 'in')
            <form method="POST" action="{{ route('offers.accept', $offer) }}" data-confirm="{{ $listedItem->card->name }} moves to {{ $other->name }}. You get {{ Format::money($offer->amount) }}{{ $offer->tradeItem ? ' and '.$offer->tradeItem->card->name.', '.$offer->tradeItem->grade_text : '' }}. Other offers on this card are declined." data-confirm-title="Accept this offer?" data-confirm-ok="Accept offer">
                @csrf
                <button class="btn btn-primary btn-sm">Accept</button>
            </form>
            <form method="POST" action="{{ route('offers.decline', $offer) }}">
                @csrf
                <button class="btn btn-outline-secondary btn-sm">Decline</button>
            </form>
        @else
            <form method="POST" action="{{ route('offers.withdraw', $offer) }}" data-confirm="{{ $other->name }} can no longer accept it. You can send a new offer later." data-confirm-title="Withdraw this offer?" data-confirm-ok="Withdraw offer">
                @csrf
                <button class="btn btn-outline-secondary btn-sm">Withdraw offer</button>
            </form>
        @endif
    </div>
</div>
