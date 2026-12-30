<div class="row g-4">
    <div class="col-xl-8">
        @forelse ($wishlist as $wish)
            @php
                $best = $wish->matches->first();
                [$wishGrader, $wishGrade] = Grading::split($wish->grade_key);
            @endphp
            <div class="wish">
                <x-card-visual :card="$wish->card" :grader="$wishGrader" :grade="$wishGrade" size="v-sm" />
                <div class="min-w-0">
                    <b><a href="{{ route('prices.show', $wish->card) }}">{{ $wish->card->name }}</a></b>
                    <small>{{ $wish->grade_key ? ($wish->grade_key === 'RAW' ? 'Raw' : $wish->grade_key) : 'Any grade' }}, {{ $wish->max_price ? 'under '.Format::money($wish->max_price, 0) : 'any price' }}</small>
                    <div class="mt-1">
                        @if ($best)
                            <span class="pill pill-gain">{{ $wish->matches->count() }} listed, from {{ Format::money($best->price, $best->price < 100 ? 2 : 0) }}</span>
                        @else
                            <span class="pill pill-mist"><x-icon name="bell" class="i i-sm" />Waiting for a listing</span>
                        @endif
                    </div>
                </div>
                <div class="end">
                    @if ($best)
                        <a class="btn btn-primary btn-sm" href="{{ route('marketplace.index', ['listing' => $best->id]) }}#price-check">View listing</a>
                    @endif
                    <form method="POST" action="{{ route('wishlist.destroy', $wish) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-quiet btn-sm">Remove</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="empty">
                <span class="ic"><x-icon name="heart" class="i i-lg" /></span>
                <h3>Your wishlist is empty</h3>
                <p>Add the cards you're hunting for. You get a notification when one is listed under your price.</p>
            </div>
        @endforelse
    </div>
    <div class="col-xl-4">
        <form class="panel" method="POST" action="{{ route('wishlist.store') }}">
            @csrf
            <div class="panel-h"><h3>Add to wishlist</h3></div>
            <div class="mb-3">
                <label class="form-label" for="w_card">Card</label>
                <select class="form-select" id="w_card" name="card_id" required>
                    <option value="">Pick a card</option>
                    @foreach ($cards->groupBy(fn ($c) => $c->cardSet->name) as $setName => $group)
                        <optgroup label="{{ $setName }}">
                            @foreach ($group as $catalogCard)
                                <option value="{{ $catalogCard->id }}">{{ $catalogCard->name }}{{ $catalogCard->number ? ' #'.$catalogCard->number : '' }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="w_grade">Grade</label>
                <select class="form-select" id="w_grade" name="grade_key">
                    <option value="">Any grade</option>
                    @foreach ($gradeKeys as $k)
                        <option value="{{ $k }}">{{ $k === 'RAW' ? 'Raw' : $k }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-4">
                <label class="form-label" for="w_max">Max price</label>
                <div class="input-group">
                    <span class="input-group-text">$</span>
                    <input class="form-control" id="w_max" name="max_price" type="number" step="0.01" min="0" placeholder="Optional">
                </div>
            </div>
            <button class="btn btn-primary w-100"><x-icon name="heart" />Add to wishlist</button>
        </form>
    </div>
</div>
