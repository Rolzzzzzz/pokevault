{{-- Buy / Make offer modal. Filled in by public/js/pokevault.js from the "Make offer" button --}}
<div class="modal fade" id="offerModal" @if ($errors->offer->any()) data-reopen="{{ old('listing_id') }}" @endif tabindex="-1" aria-labelledby="offerModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form class="modal-content" method="POST" action="{{ route('marketplace.index') }}">
            @csrf
            <input type="hidden" name="listing_id" id="offer_listing_id" value="{{ old('listing_id') }}">
            <div class="modal-header">
                <h2 class="modal-title" id="offerModalTitle">Make an offer</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body d-grid gap-4">
                @if ($errors->offer->any())
                    <div class="alert alert-danger mb-0" role="alert"><x-icon name="alert" /><div>{{ $errors->offer->first() }}</div></div>
                @endif
                <div class="item-sum">
                    <img data-o="img" alt="" style="height:96px;border-radius:6px">
                    <div class="info min-w-0">
                        <b data-o="name"></b>
                        <span class="text-mist fs-14" data-o="meta"></span>
                        <div class="d-flex align-items-center gap-2 mt-2 fs-13 text-mist">
                            <img class="avatar avatar-sm" data-o="avatar" alt="">
                            <span class="text-body fw-medium" data-o="seller"></span>
                        </div>
                    </div>
                    <div class="end">
                        <span class="label">Listed at</span>
                        <div class="num fs-4" data-o="price"></div>
                        <span class="text-mist fs-13" data-o="avg"></span>
                    </div>
                </div>

                <div>
                    <label class="form-label" for="offer_amount">Your cash offer</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input class="form-control form-control-lg" id="offer_amount" name="amount" type="number" min="0" step="0.01" value="{{ old('amount') }}" required>
                        <span class="input-group-text fs-13" data-o="under"></span>
                    </div>
                    <div class="d-flex gap-2 flex-wrap mt-2">
                        <button type="button" class="chip" data-pct="5">5% under</button>
                        <button type="button" class="chip" data-pct="10">10% under</button>
                        <button type="button" class="chip" data-pct="15">15% under</button>
                    </div>
                </div>

                <div>
                    <label class="form-label" for="trade_item_id">Add a card from your vault (optional)</label>
                    <select class="form-select" id="trade_item_id" name="trade_item_id">
                        <option value="">No card, cash only</option>
                        @foreach ($tradeItems as $tradeItem)
                            <option value="{{ $tradeItem->id }}" @selected((string) old('trade_item_id') === (string) $tradeItem->id)>{{ $tradeItem->card->name }}, {{ $tradeItem->grade_text }} (value {{ Format::money($tradeItem->market_value, 0) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="expires_in">Offer expires in</label>
                        <select class="form-select" id="expires_in" name="expires_in">
                            <option value="24">24 hours</option>
                            <option value="48" selected>48 hours</option>
                            <option value="72">72 hours</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="shipping">Shipping</label>
                        <select class="form-select" id="shipping" name="shipping">
                            <option value="Tracked and insured">Tracked and insured</option>
                            <option value="Standard tracked">Standard tracked</option>
                            <option value="Meet up">Meet up</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="form-label" for="message">Message to <span data-o="sellerFirst">the seller</span></label>
                    <textarea class="form-control" id="message" name="message" rows="2" maxlength="500" placeholder="Say hi and explain your offer">{{ old('message') }}</textarea>
                </div>

                <div class="calc">
                    <div><span>Cash offer</span><span data-o="cash">$0.00</span></div>
                    <div><span>Buyer protection (1.5%)</span><span data-o="fee">$0.00</span></div>
                    <div><span>Card from your vault</span><span data-o="trade">None</span></div>
                    <div class="t"><span>You pay if accepted</span><span class="num" data-o="total">$0.00</span></div>
                </div>
            </div>
            <div class="modal-footer">
                <span class="text-mist fs-13 me-auto d-none d-md-block" style="max-width:320px">The seller can accept or decline before the offer expires. You can withdraw it any time.</span>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><x-icon name="send" class="i i-sm" />Send offer</button>
            </div>
        </form>
    </div>
</div>
