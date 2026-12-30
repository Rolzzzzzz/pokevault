@extends('layouts.app')

@section('title', 'My vault')
@section('mobile-title', 'My vault')

@section('content')
    @php
        $s = $summary;
        [$whole, $cents] = explode('.', number_format($s['value'], 2, '.', ','));
        $ranges = ['1m' => '1M', '3m' => '3M', '1y' => '1Y'];
        $sorts = ['value_desc' => 'Value: high to low', 'value_asc' => 'Value: low to high', 'change' => 'Biggest movers', 'newest' => 'Recently added', 'name' => 'Name A to Z'];
        $filtered = request()->hasAny(['set', 'rarity', 'grader', 'q']);
    @endphp

    @include('partials.topbar', [
        'title' => 'My vault',
        'sub' => $updated ? 'Prices from '.$updated->format('M j, Y') : null,
    ])

    {{-- Portfolio overview --}}
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel value-panel h-100">
                <img class="dial" src="{{ asset('images/backgrounds/vault-dial.svg') }}" alt="">
                <div class="value-top">
                    <div>
                        <span class="label">Vault value</span>
                        <div class="num big">${{ $whole }}<span class="c">.{{ $cents }}</span></div>
                        <div class="d-flex gap-2 align-items-center flex-wrap mt-2">
                            <x-delta :value="$s['profitPct']" />
                            <span class="text-mist fs-13">{{ Format::signedMoney($s['profit']) }} all time</span>
                            <span class="pill {{ $s['monthChange'] >= 0 ? 'pill-gain' : 'pill-loss' }}">{{ Format::signedMoney($s['monthChange']) }} vs 30 days ago</span>
                        </div>
                    </div>
                    <nav class="seg" aria-label="Chart range">
                        @foreach ($ranges as $key => $lbl)
                            <a href="{{ request()->fullUrlWithQuery(['range' => $key, 'page' => null]) }}" @class(['active' => $range === $key])>{{ $lbl }}</a>
                        @endforeach
                    </nav>
                </div>
                <x-price-chart :values="$s['values']" :labels="$s['labels']" :height="304" />
            </div>
        </div>
        <div class="col-xl-4">
            <div class="row g-3 h-100">
                <div class="col-6 col-xl-12">
                    <div class="panel stat h-100">
                        <span class="label">Cards in vault</span>
                        <div class="num v">{{ $s['count'] }}</div>
                        <div class="bar2">
                            <i style="flex: {{ max($s['graded'], 0.01) }}; background: var(--pv-gold)"></i>
                            <i style="flex: {{ max($s['raw'], 0.01) }}; background: #3A4C76"></i>
                        </div>
                        <div class="legend">
                            <span><i style="background: var(--pv-gold)"></i>{{ $s['graded'] }} graded</span>
                            <span><i style="background: #3A4C76"></i>{{ $s['raw'] }} raw</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-12">
                    <div class="panel stat h-100">
                        <span class="label">Unrealized profit</span>
                        <div @class(['num v', 'text-gain' => $s['profit'] >= 0, 'text-loss' => $s['profit'] < 0])>{{ Format::signedMoney($s['profit']) }}</div>
                        <div class="text-mist fs-13 mt-2">You paid {{ Format::money($s['cost']) }} including fees</div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="panel stat h-100">
                        <span class="label">Top gainer, last 30 days</span>
                        @if ($s['top'])
                            <a class="mover" href="{{ route('vault.show', $s['top']) }}">
                                <x-card-visual :item="$s['top']" size="v-sm" />
                                <div class="min-w-0">
                                    <b class="text-truncate">{{ $s['top']->card->name }}</b>
                                    <span class="text-mist fs-13">{{ $s['top']->grade_text }}, {{ $s['top']->card->cardSet->name }}</span>
                                    <div class="d-flex gap-2 align-items-center mt-1">
                                        <span class="num" style="font-size:18px">{{ Format::money($s['top']->market_value, 0) }}</span>
                                        <x-delta :value="$s['top']->change" />
                                    </div>
                                </div>
                            </a>
                        @else
                            <p class="text-mist mt-2 mb-0 fs-14">Add a card to see which one moves the most.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter and sorting --}}
    <div class="filters">
        <a href="{{ route('vault.index') }}" @class(['chip', 'active' => ! $filtered])>All cards <span class="count">{{ $total }}</span></a>

        <x-filter-menu param="set" icon="layers" label="Set" all="All sets" :options="$sets->pluck('name', 'slug')->all()" />
        <x-filter-menu param="rarity" icon="star" label="Rarity" all="All rarities" :options="$rarities->mapWithKeys(fn ($r) => [$r => Catalog::rarityLabel($r)])->all()" />

        <span class="sep"></span>
        @foreach (['psa' => 'PSA', 'bgs' => 'BGS', 'cgc' => 'CGC', 'raw' => 'Raw'] as $key => $lbl)
            <a href="{{ request()->fullUrlWithQuery(['grader' => request('grader') === $key ? null : $key, 'page' => null]) }}" @class(['chip', 'active' => request('grader') === $key])>{{ $lbl }}</a>
        @endforeach

        <div class="right"><x-filter-menu param="sort" icon="sort" :label="$sorts['value_desc']" :options="$sorts" :current="$sort" end /></div>
    </div>

    @if (request('q'))
        <p class="text-mist fs-14">Results for "{{ request('q') }}". <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}">Clear search</a></p>
    @endif

    {{-- Card grid --}}
    @if ($items->isEmpty())
        <div class="empty">
            <span class="ic"><x-icon name="vault" class="i i-lg" /></span>
            @if ($filtered)
                <h3>No cards match these filters</h3>
                <p>Try another set or grader, or clear the filters.</p>
                <a href="{{ route('vault.index') }}" class="btn btn-outline-secondary">Clear filters</a>
            @else
                <h3>Your vault is empty</h3>
                <p>Add a slab with its cert number, or search the catalog for a raw card.</p>
                <a href="{{ route('vault.create') }}" class="btn btn-primary"><x-icon name="plus" />Add a card</a>
            @endif
        </div>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 row-cols-xxl-5 g-3">
            @foreach ($items as $item)
                <div class="col"><x-vault-tile :item="$item" /></div>
            @endforeach
        </div>
        <div class="d-flex flex-column align-items-center gap-2 mt-4">
            {{ $items->links() }}
            <span class="text-faint fs-13">Showing {{ $items->count() }} of {{ $items->total() }} cards</span>
        </div>
    @endif
@endsection
