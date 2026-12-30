@extends('layouts.app')

@section('title', 'Add a card')
@section('mobile-title', 'Add a card')
@section('mbar-left')
    <a class="icon-btn" href="{{ route('vault.index') }}" aria-label="Cancel"><x-icon name="close" /></a>
@endsection

@php($hideErrorSummary = true)

@section('content')
    @php($stepNames = ['Identify the card', 'Card details', 'Photos', 'Purchase'])

    <div class="topbar keep">
        <div>
            <div class="crumb"><a href="{{ route('vault.index') }}"><x-icon name="chevron-left" /> My vault</a></div>
            <h1 class="mt-1">Add a card</h1>
        </div>
        <div class="ms-auto"><a href="{{ route('vault.index') }}" class="btn btn-quiet"><x-icon name="close" />Cancel</a></div>
    </div>

    <div class="stepper">
        @foreach ($stepNames as $i => $stepName)
            <button type="button" class="s" data-step-dot="{{ $i + 1 }}"><span class="n">{{ $i + 1 }}</span>{{ $stepName }}</button>
            @if (! $loop->last)<span class="ln"></span>@endif
        @endforeach
    </div>
    <div class="stepper-m d-md-none mb-3">
        <div class="d-flex justify-content-between fs-13 text-mist mb-2"><span id="stepLabel">Step 1 of 4</span><b class="fw-medium text-body" id="stepName">{{ $stepNames[0] }}</b></div>
        <div class="bars"><i class="cur"></i><i></i><i></i><i></i></div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><x-icon name="alert" /><div>Some details need another look. The step with the problem is open below.</div></div>
    @endif

    <form id="wizard" method="POST" action="{{ route('vault.store') }}" enctype="multipart/form-data" data-lookup="{{ route('vault.lookup') }}" data-search="{{ route('vault.search') }}" @if ($picked) data-picked="{{ json_encode($picked) }}" @endif novalidate>
        @csrf
        <input type="hidden" name="card_id" id="card_id" value="{{ old('card_id') }}">

        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Step 1: certification / barcode lookup --}}
                <section class="panel wstep" data-step="1">
                    <div class="wh">
                        <span class="n">1</span>
                        <div><h2>Identify the card</h2><p>Look up the cert number on the slab, or search the catalog by name.</p></div>
                    </div>
                    <div class="row g-3 align-items-end">
                        <div class="col-sm-4">
                            <label class="form-label" for="grader">Grader</label>
                            <select class="form-select @error('grader') is-invalid @enderror" name="grader" id="grader" required aria-describedby="graderHint">
                                @foreach (['PSA' => 'PSA', 'BGS' => 'BGS (Beckett)', 'CGC' => 'CGC', 'RAW' => 'Raw, not graded'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected(old('grader', 'PSA') === $val)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-5 only-graded">
                            <label class="form-label" for="cert_number">Cert number</label>
                            <input class="form-control" id="cert_number" name="cert_number" value="{{ old('cert_number') }}" placeholder="e.g. 90412233" inputmode="numeric" maxlength="40">
                        </div>
                        <div class="col-sm-3 only-graded">
                            <button type="button" class="btn btn-outline-secondary w-100" id="lookupBtn" style="min-height:46px"><x-icon name="search" />Look up</button>
                        </div>
                    </div>
                    <p class="form-text mb-0 only-raw" id="graderHint">Raw cards have no cert number, so find yours by name below.</p>
                    <div class="or only-graded"><span>or</span></div>
                    <div class="cat-search">
                        <label class="form-label" for="catalogSearch">Find it in the catalog</label>
                        <div class="with-icon"><x-icon name="search" /><input class="form-control" id="catalogSearch" type="search" autocomplete="off" placeholder="Card name, set or number" aria-controls="catalogResults"></div>
                        <div class="cat-results" id="catalogResults" aria-live="polite"></div>
                    </div>
                    <div class="result-box d-none" id="lookupResult">
                        <img id="resultImg" alt="">
                        <div>
                            <b id="resultTitle"></b>
                            <div class="ok d-flex gap-1 align-items-center mt-1"><x-icon name="circle-check" class="i i-sm" /><span id="resultNote"></span></div>
                        </div>
                    </div>
                    <div class="alert alert-danger mt-3 mb-0 d-none" id="lookupError" role="alert"></div>
                    @env('local')
                    <div class="tip only-graded">
                        <x-icon name="info" class="i i-sm" />
                        <span>Demo certs to try: PSA 90412233 (Articuno), PSA 70001234 (Pikachu), CGC 4120001122 (Umbreon ex), BGS 0012999001 (Gengar ex).</span>
                    </div>
                    @endenv
                    <div class="step-nav">
                        <button type="button" class="btn btn-quiet" id="typeMyself" data-next>Not listed, type it myself</button>
                        <button type="button" class="btn btn-primary" data-next>Continue<x-icon name="chevron-right" /></button>
                    </div>
                </section>

                {{-- Step 2: manual entry --}}
                <section class="panel wstep" data-step="2">
                    <div class="wh">
                        <span class="n">2</span>
                        <div><h2>Card details</h2><p>Check what we found, or type the details yourself.</p></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="card_name">Card name</label>
                            <input class="form-control @error('card_name') is-invalid @enderror" id="card_name" name="card_name" value="{{ old('card_name') }}" list="cardNames" required maxlength="120" placeholder="e.g. Charizard">
                            @error('card_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <datalist id="cardNames">
                                @foreach ($cardNames as $cardName)
                                    <option value="{{ $cardName }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="language">Language</label>
                            <select class="form-select" id="language" name="language">
                                @foreach (Catalog::LANGUAGES as $lang)
                                    <option value="{{ $lang }}" @selected(old('language', 'English') === $lang)>{{ $lang }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="set_name">Set</label>
                            <input class="form-control @error('set_name') is-invalid @enderror" id="set_name" name="set_name" value="{{ old('set_name') }}" list="setNames" required maxlength="120" placeholder="e.g. 30th Celebration">
                            @error('set_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <datalist id="setNames">
                                @foreach ($sets as $catalogSet)
                                    <option value="{{ $catalogSet->name }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="number">Card number</label>
                            <input class="form-control" id="number" name="number" value="{{ old('number') }}" placeholder="e.g. 132" maxlength="20">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="year">Year</label>
                            <input class="form-control @error('year') is-invalid @enderror" id="year" name="year" type="number" min="1996" max="2100" value="{{ old('year', date('Y')) }}">
                            @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="rarity">Rarity</label>
                            <select class="form-select" id="rarity" name="rarity">
                                <option value="">Not sure</option>
                                @foreach (Catalog::RARITIES as $key => $rarityInfo)
                                    <option value="{{ $key }}" @selected(old('rarity') === $key)>{{ $rarityInfo[0] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4 only-graded">
                            <label class="form-label" for="grade">Grade</label>
                            <select class="form-select @error('grade') is-invalid @enderror" id="grade" name="grade">
                                <option value="">Pick a grade</option>
                                @foreach (Grading::GRADES as $g)
                                    <option value="{{ $g }}" @selected((string) old('grade') === $g)>{{ $g }}</option>
                                @endforeach
                            </select>
                            @error('grade')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-4 only-raw">
                            <label class="form-label" for="condition">Condition</label>
                            <select class="form-select" id="condition" name="condition">
                                @foreach (Grading::CONDITIONS as $key => $label)
                                    <option value="{{ $key }}" @selected(old('condition', 'NM') === $key)>{{ $label }} ({{ $key }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="type">Type</label>
                            <select class="form-select" id="type" name="type">
                                <option value="">Not sure</option>
                                @foreach (array_keys(Catalog::TYPES) as $typeName)
                                    <option value="{{ $typeName }}" @selected(old('type') === $typeName)>{{ $typeName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <span class="form-label d-block">Finish</span>
                            <div class="d-flex gap-2 flex-wrap">
                                @foreach (Catalog::FINISHES as $i => $finish)
                                    <input type="checkbox" class="btn-check" name="finish[]" value="{{ $finish }}" id="finish{{ $i }}" autocomplete="off" @checked(in_array($finish, old('finish', []), true))>
                                    <label class="chip" for="finish{{ $i }}">{{ $finish }}</label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="step-nav">
                        <button type="button" class="btn btn-outline-secondary" data-prev>Back</button>
                        <button type="button" class="btn btn-primary" data-next>Continue<x-icon name="chevron-right" /></button>
                    </div>
                </section>

                {{-- Step 3: photo upload --}}
                <section class="panel wstep" data-step="3">
                    <div class="wh">
                        <span class="n">3</span>
                        <div><h2>Photos</h2><p>Add both sides. Clear photos sell faster and help verify trades.</p></div>
                    </div>
                    <div class="row g-3">
                        @foreach (['front' => 'Front', 'back' => 'Back'] as $side => $lbl)
                            <div class="col-6">
                                <div class="label mb-2">{{ $lbl }}</div>
                                <label class="drop" id="drop-{{ $side }}">
                                    <img class="preview" alt="{{ $lbl }} photo preview">
                                    <span class="empty-ui">
                                        <span class="ic"><x-icon name="upload" class="i i-lg" /></span>
                                        <b class="fw-medium">Add the {{ strtolower($lbl) }} photo</b>
                                        <span class="text-mist fs-13">Click or drop a file here</span>
                                        <span class="text-faint" style="font-size:12.5px">JPG or PNG, up to 10 MB</span>
                                    </span>
                                    <input type="file" name="{{ $side }}_photo" accept="image/*">
                                </label>
                                @error($side.'_photo')<div class="text-loss fs-13 mt-1">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="tip"><x-icon name="info" class="i i-sm" /><span>Shoot on a dark, matte surface and tilt the slab slightly to avoid glare. No photo yet? We use the catalog image until you add one.</span></div>
                    <div class="step-nav">
                        <button type="button" class="btn btn-outline-secondary" data-prev>Back</button>
                        <button type="button" class="btn btn-primary" data-next>Continue<x-icon name="chevron-right" /></button>
                    </div>
                </section>

                {{-- Step 4: purchase details & vault sync --}}
                <section class="panel wstep" data-step="4">
                    <div class="wh">
                        <span class="n">4</span>
                        <div><h2>Purchase</h2><p>Used for your profit and loss. Only you can see this.</p></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="purchase_price">Price paid</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input class="form-control @error('purchase_price') is-invalid @enderror" type="number" step="0.01" min="0" id="purchase_price" name="purchase_price" value="{{ old('purchase_price') }}" required>
                            </div>
                            @error('purchase_price')<div class="text-loss fs-13 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="fees">Fees and shipping</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input class="form-control" type="number" step="0.01" min="0" id="fees" name="fees" value="{{ old('fees', '0') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="purchased_at">Date bought</label>
                            <input class="form-control" type="date" id="purchased_at" name="purchased_at" max="{{ date('Y-m-d') }}" value="{{ old('purchased_at', date('Y-m-d')) }}">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="purchased_from">Bought from</label>
                            <input class="form-control" id="purchased_from" name="purchased_from" value="{{ old('purchased_from') }}" maxlength="120" placeholder="e.g. CardHarbor, a local shop, a friend">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="storage_location">Stored in</label>
                            <input class="form-control" id="storage_location" name="storage_location" value="{{ old('storage_location') }}" maxlength="120" placeholder="e.g. Box B, row 1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="price_alert">Alert me when the value is above</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input class="form-control" type="number" step="0.01" min="0" id="price_alert" name="price_alert" value="{{ old('price_alert') }}" placeholder="Optional">
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="opt" for="track_price">
                            <span><b>Follow the price guide</b><small>Off: the card counts at the price you paid.</small></span>
                            <input type="hidden" name="track_price" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="track_price" name="track_price" value="1" @checked(old('track_price', '1') === '1')>
                        </label>
                        <label class="opt" for="is_public">
                            <span><b>Show on public profile</b><small>Other collectors can see the card, not what you paid.</small></span>
                            <input type="hidden" name="is_public" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_public" name="is_public" value="1" @checked(old('is_public') === '1')>
                        </label>
                    </div>
                    <div class="step-nav">
                        <button type="button" class="btn btn-outline-secondary" data-prev>Back</button>
                        <button type="submit" class="btn btn-primary"><x-icon name="vault" />Add to vault</button>
                    </div>
                </section>
            </div>

            {{-- Live preview --}}
            <div class="col-lg-4">
                <aside class="panel summary">
                    <div class="panel-h"><h3>Preview</h3></div>
                    <div class="preview"><img id="sumImg" src="{{ asset('images/placeholders/cards/card-back.svg') }}" alt="" style="max-height:280px;border-radius:12px"></div>
                    <div class="mt-3"><b class="serif fs-5" id="sumName">Your card</b><div class="text-mist fs-14" id="sumMeta"></div></div>
                    <div class="d-flex justify-content-between align-items-end mt-3 p-3 rounded-3" style="background:var(--pv-bg-deep)">
                        <div><span class="label">Estimated value</span><div class="num fs-3" id="sumValue">–</div></div>
                        <span class="text-mist fs-13 text-end" id="sumValueNote">Pick a card<br>and grade</span>
                    </div>
                    <div class="checklist">
                        <div data-check="identify"><span class="c"><x-icon name="check" /></span>Card identified</div>
                        <div data-check="details"><span class="c"><x-icon name="check" /></span>Details confirmed</div>
                        <div data-check="photos"><span class="c"><x-icon name="check" /></span>Front and back photos</div>
                        <div data-check="purchase"><span class="c"><x-icon name="check" /></span>Purchase details</div>
                    </div>
                    <p class="text-mist fs-13 mb-0">Photos are optional. You can add them later.</p>
                </aside>
            </div>
        </div>
    </form>
@endsection
