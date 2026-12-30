@extends('layouts.site')

@section('content')
    {{-- Market ticker (current card prices) --}}
    <div class="ticker" aria-label="Current card prices">
        <a class="live" href="{{ route('prices.index') }}"><x-icon name="chart-line" class="i i-sm" />Price guide</a>
        <div class="track">
            @foreach ([1, 2] as $copy)
                @foreach ($ticker as $row)
                    <a class="it" href="{{ route('prices.show', ['card' => $row['card_id'], 'grade' => $row['grade_key']]) }}" @if ($copy === 2) aria-hidden="true" tabindex="-1" @endif>
                        <b>{{ $row['card']->name }}</b>
                        <span class="text-mist">{{ $row['grade_key'] === 'RAW' ? 'Raw' : $row['grade_key'] }}</span>
                        <span class="num">{{ Format::money($row['price'], 0) }}</span>
                        <x-delta :value="$row['change']" />
                    </a>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- Hero --}}
    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <h1>Know what your graded cards are worth</h1>
                    <p class="lead">Keep your slabs and raw cards in one private vault. PokéVault tracks what each card is worth from real sales, and lets you sell or trade without leaving it.</p>
                    <div class="d-flex flex-column flex-sm-row gap-3 mt-4 pt-2">
                        @auth
                            <a href="{{ route('vault.index') }}" class="btn btn-primary btn-lg">Open my vault</a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Create your vault</a>
                        @endauth
                        <a href="{{ route('marketplace.index') }}" class="btn btn-outline-secondary btn-lg"><x-icon name="store" />Browse the marketplace</a>
                    </div>
                    <div class="facts">
                        <span><x-icon name="shield-check" />PSA, BGS and CGC cert lookup</span>
                        <span><x-icon name="chart-line" />Prices from real sales</span>
                        <span><x-icon name="lock" />Private until you list</span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img class="hero-art" src="{{ asset('images/banners/hero-slabs.svg') }}" alt="Three graded cards: Jirachi ex, Charizard and Mewtwo ex">
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="section container" id="how">
        <div class="section-h">
            <h2>Add a slab with its cert number</h2>
            <p>Type the cert number from the label. We fill in the card, set and grade, so you only check the details and add photos.</p>
        </div>
        <div class="steps row g-0">
            <div class="col-lg-4">
                <div class="step">
                    <span class="n">1</span>
                    <h3>Look up the cert</h3>
                    <p>Type the number printed on the slab label.</p>
                    <div class="demo">
                        <div class="demo-input"><x-grade-badge grader="PSA" grade="10" /><span>84239017</span><span class="ms-auto text-faint"><x-icon name="scan-barcode" /></span></div>
                        <div class="found">
                            <img src="{{ asset('images/slabs/slab-charizard-classic.svg') }}" alt="" style="height:52px">
                            <div><b>Charizard, Celebration Classic</b><small><x-icon name="circle-check" class="i i-sm" />Found with PSA</small></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="step">
                    <span class="n">2</span>
                    <h3>Check the details</h3>
                    <p>Confirm set, year and condition, then add front and back photos.</p>
                    <div class="demo">
                        <div class="d-flex gap-2 flex-wrap"><x-rarity-badge rarity="sir" style="height:26px" /><x-grade-badge grader="CGC" grade="10" /></div>
                        <div class="kv" style="gap:12px">
                            <div><span class="label">Set</span><b>30th Celebration</b></div>
                            <div><span class="label">Number</span><b>155</b></div>
                            <div><span class="label">Year</span><b>2026</b></div>
                            <div><span class="label">Language</span><b>English</b></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="step">
                    <span class="n">3</span>
                    <h3>Watch its value</h3>
                    <p>Prices follow recent sales, and an alert tells you when a card passes the value you set.</p>
                    <div class="demo">
                        @if ($lead)
                            <div class="d-flex align-items-baseline gap-2">
                                <span class="num" style="font-size:30px">{{ Format::money($lead['price'], 0) }}</span>
                                <x-delta :value="$lead['change']" />
                            </div>
                            <div class="text-mist fs-13">{{ $lead['card']->name }}, {{ $lead['grade_key'] }}</div>
                            <x-price-chart :values="$leadHistory" :height="74" :axis="false" />
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Price guide preview --}}
    <section class="section container" id="prices">
        <div class="row gy-5 gx-lg-5 align-items-center">
            <div class="col-lg-7">
                <div class="panel value-panel">
                    <img class="dial" src="{{ asset('images/backgrounds/vault-dial.svg') }}" alt="">
                    <div class="value-top">
                        <div>
                            <span class="label">PokéVault index, top 12 slabs</span>
                            <div class="num big">{{ Format::money(collect($index)->last() ?? 0, 0) }}</div>
                            <div class="d-flex gap-2 align-items-center mt-1"><x-delta :value="$indexChange" /><span class="text-mist fs-13">over the last 12 months</span></div>
                        </div>
                    </div>
                    <x-price-chart :values="$index" :labels="$indexLabels" :height="200" />
                    <div class="divider"></div>
                    <div class="row g-3">
                        <div class="col-4"><span class="label">Cards tracked</span><div class="num fs-4">{{ $cardCount }}</div></div>
                        <div class="col-4"><span class="label">Sales this week</span><div class="num fs-4">{{ $salesWeek }}</div></div>
                        <div class="col-4"><span class="label">Graders</span><div class="num fs-4">3</div></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <h2 class="display-6 mb-3" style="font-weight:600">See your collection the way a dealer would</h2>
                <p class="text-mist" style="font-size:16px">Every card carries its purchase price, current value and sales history, so you know exactly which slabs are carrying your vault.</p>
                <div class="mt-4">
                    <div class="feat"><span class="ic"><x-icon name="chart-line" /></span><div><b>Price history for every card</b><p>Weekly values from completed sales, split by grade.</p></div></div>
                    <div class="feat"><span class="ic"><x-icon name="trade" /></span><div><b>Trade with collectors you can check</b><p>Offer cash, a card from your vault, or both.</p></div></div>
                    <div class="feat"><span class="ic"><x-icon name="bell" /></span><div><b>Wishlist alerts</b><p>Get a notification when a card you want is listed under your price.</p></div></div>
                </div>
                <a href="{{ route('prices.index') }}" class="btn btn-outline-secondary mt-3">Open the price guide<x-icon name="chevron-right" class="i i-sm" /></a>
            </div>
        </div>
    </section>

    {{-- Recently sold --}}
    <section class="section container" id="sold">
        <div class="section-h">
            <h2>Recently sold on PokéVault</h2>
            <p>Completed sales from collectors. Every sale feeds the price guide.</p>
        </div>
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3">
            @foreach ($recentSales as $sale)
                <div class="col">
                    <a class="sold" href="{{ route('prices.show', ['card' => $sale->card_id, 'grade' => $sale->grade_key]) }}">
                        <div class="media"><x-card-visual :card="$sale->card" :grader="$sale->grader" :grade="$sale->grade" /></div>
                        <b class="text-truncate">{{ $sale->card->name }}</b>
                        <div class="row-line"><span>{{ $sale->grade_key }}, {{ $sale->sold_at->diffForHumans() }}</span><span class="num">{{ Format::money($sale->price, 0) }}</span></div>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Call to action --}}
    <section class="section container">
        <div class="cta-banner">
            <h2>Start with one card</h2>
            <p>Look up a cert number or search the catalog by name. Your vault stays private until you list a card.</p>
            @auth
                <a href="{{ route('vault.create') }}" class="btn btn-primary btn-lg">Add a card</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Create your vault</a>
            @endauth
        </div>
    </section>
@endsection
