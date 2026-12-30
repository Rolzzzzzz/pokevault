@extends('layouts.app')

@section('title', $item->card->name)
@section('mbar-left')
    <a class="icon-btn" href="{{ route('vault.index') }}" aria-label="Back to my vault"><x-icon name="chevron-left" /></a>
@endsection
@section('mobile-title', $item->card->name)

@section('content')
    @php
        $card = $item->card;
        $listing = $item->activeListing;
        [$whole, $cents] = explode('.', number_format($item->market_value, 2, '.', ','));
        $profitPct = $item->cost > 0 ? $item->profit / $item->cost * 100 : 0;
        $ranges = ['1m' => '1M', '3m' => '3M', '1y' => '1Y'];
    @endphp

    <div class="topbar">
        <div class="crumb">
            <a href="{{ route('vault.index') }}"><x-icon name="chevron-left" /> My vault</a>
            <x-icon name="chevron-right" class="i i-sm" />
            <a href="{{ route('vault.index', ['set' => $card->cardSet->slug]) }}">{{ $card->cardSet->name }}</a>
            <x-icon name="chevron-right" class="i i-sm" />
            <b>{{ $card->name }}</b>
        </div>
        <form class="search" action="{{ route('vault.index') }}" method="GET" role="search">
            <x-icon name="search" />
            <input class="form-control" type="search" name="q" placeholder="Search cards, sets or cert numbers" aria-label="Search">
        </form>
        @include('partials.bell')
        @include('partials.account-menu')
    </div>

    <div class="detail-grid">
        <div class="col-l">
            {{-- High-res preview: front / back / 3D tilt --}}
            <div class="panel viewer o1">
                <div class="stage">
                    <img class="dial" src="{{ asset('images/backgrounds/vault-dial.svg') }}" alt="">
                    <div class="js-tilt">
                        <div data-side-panel="front"><x-card-visual :item="$item" size="v-lg" /></div>
                        <div data-side-panel="back" class="d-none"><x-card-visual :item="$item" side="back" size="v-lg" /></div>
                    </div>
                    <div class="tools">
                        <div class="seg">
                            <button type="button" class="active" data-side="front">Front</button>
                            <button type="button" data-side="back">Back</button>
                            <button type="button" data-tilt><x-icon name="rotate" class="i i-sm" />3D view</button>
                        </div>
                        <a class="icon-btn" href="{{ $item->front_url }}" target="_blank" rel="noopener" aria-label="Open the full size photo"><x-icon name="maximize" /></a>
                    </div>
                    <div class="hint d-none d-lg-block">Turn on 3D view, then move your pointer over the card</div>
                </div>
                <div class="thumbs">
                    <button type="button" class="thumb active" data-side="front"><img src="{{ $item->front_url }}" alt="Front"></button>
                    <button type="button" class="thumb" data-side="back"><img src="{{ $item->back_url }}" alt="Back"></button>
                    <a class="thumb add" href="{{ route('vault.edit', $item) }}#photos" aria-label="Add or replace photos"><x-icon name="camera" /></a>
                </div>
            </div>

            {{-- Purchase details --}}
            <div class="panel o6">
                <div class="panel-h">
                    <h3>Your purchase</h3>
                    <a class="act" href="{{ route('vault.edit', $item) }}"><x-icon name="edit" class="i i-sm" />Edit</a>
                </div>
                <div class="kv">
                    <div><span class="label">Bought from</span><b>{{ $item->purchased_from ?: 'Not set' }}</b></div>
                    <div><span class="label">Date</span><b>{{ $item->purchased_at?->format('M j, Y') ?? 'Not set' }}</b></div>
                    <div><span class="label">Price</span><b>{{ Format::money($item->purchase_price) }}</b></div>
                    <div><span class="label">Fees and shipping</span><b>{{ Format::money($item->fees) }}</b></div>
                    <div><span class="label">Stored in</span><b>{{ $item->storage_location ?: 'Not set' }}</b></div>
                    <div><span class="label">Price alert</span><b @class(['text-gold' => $item->price_alert])>{{ $item->price_alert ? 'Above '.Format::money($item->price_alert, 0).($item->price_alerted_at ? ', reached' : '') : 'Off' }}</b></div>
                </div>
                @if ($item->notes)
                    <div class="divider"></div>
                    <span class="label">Notes</span>
                    <p class="mt-1 mb-0 fs-14">{{ $item->notes }}</p>
                @endif
                <div class="divider"></div>
                <div class="d-flex gap-3 flex-wrap fs-13 text-mist">
                    <span><x-icon :name="$item->track_price ? 'circle-check' : 'minus'" class="i i-sm" /> Price tracking {{ $item->track_price ? 'on' : 'off' }}</span>
                    <span><x-icon :name="$item->is_public ? 'eye' : 'lock'" class="i i-sm" /> {{ $item->is_public ? 'Visible on your profile' : 'Private' }}</span>
                </div>
            </div>
        </div>

        <div class="col-r">
            {{-- Title, value and action menu --}}
            <div class="panel title-block o2">
                <div class="d-flex gap-2 align-items-center flex-wrap">
                    <x-rarity-badge :rarity="$card->rarity" style="height:26px" />
                    <x-grade-badge :grader="$item->grader" :grade="$item->grade" :condition="$item->condition" />
                    @if ($card->element_icon)
                        <img class="elem-img" src="{{ $card->element_icon }}" alt="{{ $card->type }} type" title="{{ $card->type }} type">
                    @endif
                </div>
                <h1>{{ $card->name }}</h1>
                <div class="sub">{{ collect([$card->cardSet->name, $card->number ? '#'.$card->number : null, $card->year, $card->language])->filter()->join(', ') }}</div>
                <div class="price-row">
                    <div>
                        <span class="label">Current value</span>
                        <div class="num big">${{ $whole }}<span class="c">.{{ $cents }}</span></div>
                        <div class="d-flex flex-wrap column-gap-2 align-items-center mt-1">
                            <x-delta :value="$profitPct" />
                            <span class="text-mist fs-14">{{ Format::signedMoney($item->profit) }} since you bought it</span>
                        </div>
                    </div>
                    <span class="icon-pair">
                    <a class="icon-btn" href="{{ route('vault.edit', $item) }}" title="Edit" aria-label="Edit"><x-icon name="edit" /></a>
                    <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#removeModal" title="Remove" aria-label="Remove from vault"><x-icon name="trash" /></button>
                    </span>
                    <div class="actions">
                        @if ($listing)
                            <span class="pill pill-gold align-self-center">Listed for {{ Format::money($listing->price) }}</span>
                            <form method="POST" action="{{ route('listings.destroy', $listing) }}" data-confirm="{{ $card->name }} goes back to being private in your vault. Open offers will be declined." data-confirm-title="Cancel this listing?" data-confirm-ok="Cancel listing">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-secondary">Cancel listing</button>
                            </form>
                            <a class="btn btn-quiet" href="{{ route('marketplace.index', ['tab' => 'offers']) }}">See offers</a>
                        @else
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#listModal"><x-icon name="tag" />List for sale</button>
                            <a class="btn btn-outline-secondary" href="{{ route('prices.show', ['card' => $card, 'grade' => $item->grade_key]) }}"><x-icon name="chart-line" />Price guide</a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Grading specs and certification --}}
            <div class="panel o3">
                @if ($item->isGraded())
                    <div class="panel-h">
                        <h3>Grading and certification</h3>
                        @if ($cert)
                            <span class="act text-gain"><x-icon name="badge-check" class="i i-sm" />Verified with {{ $item->grader }}</span>
                        @else
                            <span class="act">Not in our registry</span>
                        @endif
                    </div>
                    <div class="cert-grid">
                        <div><span class="label">Grader</span><b><i style="display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--{{ strtolower($item->grader) }})"></i>{{ $item->grader }}</b></div>
                        <div><span class="label">Grade</span><b>{{ Grading::fmt($item->grade) }}, {{ $item->grade_label }}</b></div>
                        <div><span class="label">Cert number</span><b>{{ $item->cert_number ?: 'Not added' }}</b></div>
                        <div><span class="label">Graded on</span><b>{{ $cert?->graded_at?->format('M j, Y') ?? 'Unknown' }}</b></div>
                        <div><span class="label">Population at this grade</span><b>{{ $cert ? number_format($cert->population) : 'Unknown' }}</b></div>
                        <div><span class="label">Graded higher</span><b>{{ $cert ? number_format($cert->population_higher) : 'Unknown' }}</b></div>
                    </div>
                @else
                    <div class="panel-h"><h3>Condition</h3><span class="act">Raw card</span></div>
                    <div class="cert-grid">
                        <div><span class="label">Condition</span><b>{{ Grading::CONDITIONS[$item->condition ?? 'NM'] ?? $item->condition }}</b></div>
                        <div><span class="label">Finish</span><b>{{ $item->finish ?: 'Regular' }}</b></div>
                        <div><span class="label">Language</span><b>{{ $card->language }}</b></div>
                    </div>
                    <div class="tip"><x-icon name="info" class="i i-sm" /><span>Sending this card for grading? Add it again with its cert number when the slab comes back.</span></div>
                @endif
            </div>

            {{-- Price analytics --}}
            <div class="panel o4">
                <div class="panel-h">
                    <h3>Price history</h3>
                    <nav class="seg ms-auto" aria-label="Chart range">
                        @foreach ($ranges as $key => $lbl)
                            <a href="{{ request()->fullUrlWithQuery(['range' => $key]) }}" @class(['active' => $range === $key])>{{ $lbl }}</a>
                        @endforeach
                    </nav>
                </div>
                <x-price-chart :values="$values" :labels="$labels" :height="220"
                               :ref="$item->purchase_price > 0 ? $item->purchase_price : null"
                               :ref-label="'You paid '.Format::money($item->purchase_price, 0)" />
                <div class="mini-stats">
                    <div><span class="label">You paid</span><b>{{ Format::money($item->purchase_price, 0) }}</b><small>{{ $item->purchased_at?->format('M j, Y') ?? 'Date not set' }}</small></div>
                    <div><span class="label">30-day avg</span><b>{{ Format::money($stats['avg30'], 0) }}</b><small>{{ $stats['count30'] }} {{ Str::plural('sale', $stats['count30']) }}</small></div>
                    <div><span class="label">Year range</span><b>{{ $stats['low'] !== null ? Format::money($stats['low'], 0).'–'.number_format($stats['high'], 0) : 'No data' }}</b><small>Weekly values</small></div>
                    <div><span class="label">Last sale</span><b>{{ $stats['last'] ? Format::money($stats['last']->price, 0) : 'None yet' }}</b><small>{{ $stats['last']?->sold_at->format('M j, Y') }}</small></div>
                </div>
            </div>

            {{-- Recent sales --}}
            <div class="panel o5">
                <div class="panel-h">
                    <h3>Recent sales</h3>
                    <span class="act">{{ $stats['total'] }} {{ Str::plural('sale', $stats['total']) }} tracked</span>
                </div>
                @if ($recentSales->isEmpty())
                    <p class="text-mist mb-0">No sales recorded for this card and grade yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Date</th><th>Where</th><th class="d-none d-md-table-cell">Grade</th><th class="text-end">Price</th></tr></thead>
                            <tbody>
                                @foreach ($recentSales as $sale)
                                    <tr>
                                        <td>{{ $sale->sold_at->format('M j, Y') }}</td>
                                        <td><span class="src"><i>{{ collect(explode(' ', $sale->source))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') }}</i>{{ $sale->source }}</span></td>
                                        <td class="d-none d-md-table-cell">{{ $sale->grade_key === 'RAW' ? 'Raw' : $sale->grade_key }}</td>
                                        <td class="text-end num" style="font-size:16px">{{ Format::money($sale->price) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('modals')
    {{-- List for sale --}}
    <div class="modal fade" id="listModal" tabindex="-1" aria-labelledby="listModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('listings.store', $item) }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title" id="listModalTitle">List for sale</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="item-sum mb-4">
                        <x-card-visual :item="$item" size="v-sm" />
                        <div class="info"><b>{{ $item->card->name }}</b><span class="text-mist fs-14">{{ $item->grade_text }}, {{ $item->card->meta }}</span></div>
                    </div>
                    <label class="form-label" for="price">Asking price</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input class="form-control form-control-lg" id="price" name="price" type="number" min="1" step="0.01" value="{{ number_format(ceil($item->market_value), 2, '.', '') }}" required>
                    </div>
                    <div class="form-text">Current value {{ Format::money($item->market_value) }}, 30-day average {{ Format::money($stats['avg30']) }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary"><x-icon name="tag" />List for sale</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Remove from vault --}}
    <div class="modal fade" id="removeModal" tabindex="-1" aria-labelledby="removeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('vault.destroy', $item) }}">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h2 class="modal-title" id="removeModalTitle">Remove {{ $item->card->name }}?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0 text-mist">Its photos and notes are deleted, and its listing and open offers are closed. You can't undo this.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep it</button>
                    <button class="btn btn-danger"><x-icon name="trash" />Remove card</button>
                </div>
            </form>
        </div>
    </div>
@endpush
