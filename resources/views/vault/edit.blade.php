@extends('layouts.app')

@section('title', 'Edit '.$item->card->name)
@section('mobile-title', 'Edit card')
@section('mbar-left')
    <a class="icon-btn" href="{{ route('vault.show', $item) }}" aria-label="Back"><x-icon name="chevron-left" /></a>
@endsection

@section('content')
    <div class="topbar keep">
        <div>
            <div class="crumb"><a href="{{ route('vault.show', $item) }}"><x-icon name="chevron-left" /> {{ $item->card->name }}</a></div>
            <h1 class="mt-1">Edit card</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('vault.update', $item) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <div class="col-lg-8">
                <section class="panel mb-4" id="photos">
                    <div class="panel-h"><h3>Photos</h3><span class="act">Click a photo to replace it</span></div>
                    <div class="row g-3">
                        @foreach (['front' => 'Front', 'back' => 'Back'] as $side => $lbl)
                            <div class="col-6">
                                <div class="label mb-2">{{ $lbl }}</div>
                                <label class="drop filled">
                                    <img class="preview" src="{{ $side === 'front' ? $item->front_url : $item->back_url }}" alt="{{ $lbl }} photo">
                                    <input type="file" name="{{ $side }}_photo" accept="image/*">
                                </label>
                                @error($side.'_photo')<div class="text-loss fs-13 mt-1">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="form-text mt-2">JPG or PNG, up to 10 MB each.</div>
                </section>

                <section class="panel mb-4">
                    <div class="panel-h"><h3>Purchase details</h3><span class="act">Only you can see this</span></div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="purchase_price">Price paid</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input class="form-control @error('purchase_price') is-invalid @enderror" type="number" step="0.01" min="0" id="purchase_price" name="purchase_price" value="{{ old('purchase_price', $item->purchase_price) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fees">Fees and shipping</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input class="form-control" type="number" step="0.01" min="0" id="fees" name="fees" value="{{ old('fees', $item->fees) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="purchased_at">Date bought</label>
                            <input class="form-control" type="date" id="purchased_at" name="purchased_at" max="{{ date('Y-m-d') }}" value="{{ old('purchased_at', $item->purchased_at?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="purchased_from">Bought from</label>
                            <input class="form-control" id="purchased_from" name="purchased_from" value="{{ old('purchased_from', $item->purchased_from) }}" maxlength="120">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="storage_location">Stored in</label>
                            <input class="form-control" id="storage_location" name="storage_location" value="{{ old('storage_location', $item->storage_location) }}" maxlength="120" placeholder="e.g. Box A, row 3">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="price_alert">Alert me when the value is above</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input class="form-control" type="number" step="0.01" min="0" id="price_alert" name="price_alert" value="{{ old('price_alert', $item->price_alert) }}" placeholder="Leave empty for no alert">
                            </div>
                        </div>
                        @unless ($item->isGraded())
                            <div class="col-md-6">
                                <label class="form-label" for="condition">Condition</label>
                                <select class="form-select" id="condition" name="condition">
                                    @foreach (Grading::CONDITIONS as $key => $label)
                                        <option value="{{ $key }}" @selected(old('condition', $item->condition) === $key)>{{ $label }} ({{ $key }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endunless
                        <div class="col-12">
                            <label class="form-label" for="notes">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $item->notes) }}</textarea>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-lg-4">
                <aside class="panel summary">
                    <div class="preview"><x-card-visual :item="$item" size="v-md" /></div>
                    <div class="mt-3"><b class="serif fs-5">{{ $item->card->name }}</b><div class="text-mist fs-14">{{ $item->grade_text }}, {{ $item->card->meta }}</div></div>
                    <label class="opt mt-3" for="track_price">
                        <span><b>Follow the price guide</b><small>Off: the card counts at the price you paid.</small></span>
                        <input type="hidden" name="track_price" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="track_price" name="track_price" value="1" @checked(old('track_price', $item->track_price))>
                    </label>
                    <label class="opt" for="is_public">
                        <span><b>Show on public profile</b><small>Other collectors can see the card, not what you paid.</small></span>
                        <input type="hidden" name="is_public" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_public" name="is_public" value="1" @checked(old('is_public', $item->is_public))>
                    </label>
                    <div class="d-grid gap-2 mt-3">
                        <button class="btn btn-primary btn-lg"><x-icon name="check" />Save changes</button>
                        <a class="btn btn-quiet" href="{{ route('vault.show', $item) }}">Cancel</a>
                    </div>
                </aside>
            </div>
        </div>
    </form>
@endsection
