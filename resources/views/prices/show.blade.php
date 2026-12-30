@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('title', $card->name.' prices')
@section('mobile-title', $card->name)
@section('mbar-left')
    <a class="icon-btn" href="{{ route('prices.index') }}" aria-label="Back to the price guide"><x-icon name="chevron-left" /></a>
@endsection

@section('content')
    @php
        $cents = fn ($v) => Format::money($v, $v < 100 ? 2 : 0);
        $keyText = fn ($k) => $k === 'RAW' ? 'Raw' : $k;
        $change = $key ? \App\Services\Pricing::change($card->id, $key) : null;
    @endphp

    <div class="topbar">
        <div class="crumb">
            <a href="{{ route('prices.index') }}"><x-icon name="chevron-left" /> Price guide</a>
            <x-icon name="chevron-right" class="i i-sm" />
            <a href="{{ route('prices.index', ['set' => $card->cardSet->slug]) }}">{{ $card->cardSet->name }}</a>
            <x-icon name="chevron-right" class="i i-sm" />
            <b>{{ $card->name }}</b>
        </div>
        @auth
            <div class="ms-auto d-flex gap-2">@include('partials.bell') @include('partials.account-menu')</div>
        @endauth
    </div>

    <div class="detail-grid guide-detail">
        <div class="col-l">
            <div class="panel viewer o1">
                <div class="stage stage-sm"><x-card-visual :card="$card" :grader="$grader" :grade="$grade" size="v-lg" /></div>
            </div>
        </div>

        <div class="col-r">
            <div class="panel title-block o2">
                <div class="d-flex gap-2 align-items-center flex-wrap">
                    <x-rarity-badge :rarity="$card->rarity" />
                    @if ($card->element_icon)<img class="elem-img" src="{{ $card->element_icon }}" alt="{{ $card->type }} type" title="{{ $card->type }} type">@endif
                    @if ($owned->isNotEmpty())<a class="pill pill-gain" href="{{ route('vault.show', $owned->first()) }}"><x-icon name="check" class="i i-sm" />In your vault</a>@endif
                </div>
                <h1>{{ $card->name }}</h1>
                <div class="sub">{{ collect([$card->cardSet->name, $card->number ? '#'.$card->number : null, $card->year, $card->language])->filter()->join(', ') }}</div>

                @if ($grades)
                    <div class="grade-pick" role="group" aria-label="Pick a grade">
                        @foreach ($grades as $gradeKey => $price)
                            <a href="{{ route('prices.show', ['card' => $card, 'grade' => $gradeKey]) }}" @class(['active' => $gradeKey === $key]) @if ($gradeKey === $key) aria-current="true" @endif>
                                <span>{{ $keyText($gradeKey) }}</span><b class="num">{{ $cents($price) }}</b>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="actions mt-4">
                    <a class="btn btn-primary" href="{{ route('vault.create', ['card' => $card->id]) }}"><x-icon name="plus" />Add to my vault</a>
                    @if ($wished)
                        <a class="btn btn-outline-secondary" href="{{ route('marketplace.index', ['tab' => 'wishlist']) }}"><x-icon name="heart" />On your wishlist</a>
                    @else
                        <form method="POST" action="{{ route('wishlist.store') }}">
                            @csrf
                            <input type="hidden" name="stay" value="1">
                            <input type="hidden" name="card_id" value="{{ $card->id }}">
                            <button class="btn btn-outline-secondary"><x-icon name="heart" />Add to wishlist</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="panel o3">
                <div class="panel-h">
                    <h3>Price history{{ $key ? ', '.$keyText($key) : '' }}</h3>
                    @if ($change !== null)<span class="act"><x-delta :value="$change" /> vs 30 days ago</span>@endif
                </div>
                @if (count($values) > 1)
                    <x-price-chart :values="$values" :labels="$labels" :height="220" />
                @else
                    <p class="text-mist mb-0">No price history yet. It starts with the first sale on PokéVault.</p>
                @endif
            </div>

            <div class="panel o4">
                <div class="panel-h"><h3>For sale now</h3><span class="act">{{ $listings->count() }} {{ Str::plural('listing', $listings->count()) }}</span></div>
                @forelse ($listings as $listing)
                    <div class="sale-row">
                        <x-card-visual :item="$listing->vaultItem" size="v-xs" />
                        <div class="min-w-0"><b>{{ $listing->vaultItem->grade_text }}</b><small>From {{ $listing->seller->name }}, {{ $listing->created_at->diffForHumans() }}</small></div>
                        <span class="num">{{ $cents($listing->price) }}</span>
                        @if ((int) $listing->seller_id === (int) auth()->id())
                            <span class="pill pill-mist">Yours</span>
                        @else
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('marketplace.index', ['listing' => $listing->id, 'q' => $card->name]) }}">View</a>
                        @endif
                    </div>
                @empty
                    <p class="text-mist mb-0 fs-14">Nobody is selling this card right now. Add it to your wishlist to hear when it's listed.</p>
                @endforelse
            </div>

            <div class="panel o5">
                <div class="panel-h"><h3>Recent sales{{ $key ? ', '.$keyText($key) : '' }}</h3></div>
                @if ($sales->isEmpty())
                    <p class="text-mist mb-0 fs-14">No sales recorded for this grade yet.</p>
                @else
                    <table class="table align-middle">
                        <thead><tr><th>Date</th><th>Where</th><th class="text-end">Price</th></tr></thead>
                        <tbody>
                            @foreach ($sales as $sale)
                                <tr><td>{{ $sale->sold_at->format('M j, Y') }}</td><td>{{ $sale->source }}</td><td class="text-end num">{{ Format::money($sale->price) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <h2 class="block-h">Related cards</h2>
        <div class="related">
            @foreach ($related as $other)
                <a href="{{ route('prices.show', $other) }}"><x-card-visual :card="$other" /><b class="text-truncate">{{ $other->name }}</b><small class="text-truncate">{{ $other->meta }}</small></a>
            @endforeach
        </div>
    @endif
@endsection
