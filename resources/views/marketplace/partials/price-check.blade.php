{{-- Price comparison & recent sales history for the selected listing --}}
<aside class="d-grid gap-4" id="price-check">
    @if ($priceCheck)
        @php
            $pc = $priceCheck;
            $pcItem = $pc['item'];
        @endphp
        <div class="panel">
            <div class="panel-h">
                <h3>Price check</h3>
                <span class="act text-truncate">{{ $pcItem->card->name }}, {{ $pcItem->grade_text }}</span>
            </div>
            <div class="range-bar">
                <span class="mk" style="left: {{ max(12, min(88, $pc['position'])) }}%">This listing {{ Format::money($pc['listing']->price, 0) }}</span>
            </div>
            <div class="range-l">
                <span>{{ Format::money($pc['low'], 0) }} low</span>
                <span>{{ Format::money($pc['avg'], 0) }} avg</span>
                <span>{{ Format::money($pc['high'], 0) }} high</span>
            </div>
            <div class="cmp">
                <div class="best"><x-icon name="circle-check" class="i i-sm" />This listing<span class="num">{{ Format::money($pc['listing']->price, 0) }}</span></div>
                @foreach ($pc['sources'] as $source => $avg)
                    <div><x-icon :name="$source === 'Slabline Auctions' ? 'gavel' : 'globe'" class="i i-sm" />{{ $source }}, avg<span class="num">{{ Format::money($avg, 0) }}</span></div>
                @endforeach
            </div>
            <p class="text-faint fs-13 mt-3 mb-0">{{ $pc['count'] ? 'Compared with '.$pc['count'].' '.Str::plural('sale', $pc['count']).' from the last 90 days' : 'No sales in the last 90 days to compare with' }}</p>
            <a class="btn btn-outline-secondary btn-sm w-100 mt-3" href="{{ route('prices.show', ['card' => $pcItem->card_id, 'grade' => $pc['key']]) }}">Full price history</a>
        </div>

        <div class="panel">
            <div class="panel-h"><h3>Recent sales</h3><span class="act">Last 3 months</span></div>
            @if (count($pc['history']) > 1)
                <x-price-chart :values="$pc['history']" :height="90" :axis="false" />
            @endif
            <div class="mt-2">
                @forelse ($pc['recent'] as $sale)
                    <div class="sale-row">
                        <x-card-visual :card="$pcItem->card" :grader="$sale->grader" :grade="$sale->grade" size="v-xs" />
                        <div class="min-w-0">
                            <b>{{ $pcItem->card->name }}, {{ $sale->grade_key === 'RAW' ? 'Raw' : $sale->grade_key }}</b>
                            <small>{{ $sale->sold_at->format('M j') }}, {{ $sale->source }}</small>
                        </div>
                        <span class="num">{{ Format::money($sale->price, 0) }}</span>
                    </div>
                @empty
                    <p class="text-mist fs-14 mb-0">No recent sales for this grade yet.</p>
                @endforelse
            </div>
        </div>
    @else
        <div class="panel">
            <div class="panel-h"><h3>Price check</h3></div>
            <p class="text-mist mb-0">Pick a listing to compare its price with recent sales.</p>
        </div>
    @endif
</aside>
