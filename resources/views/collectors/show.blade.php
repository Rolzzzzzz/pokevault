@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('title', $collector->name)
@section('mobile-title', $collector->name)

@section('content')
    @auth
        <div class="topbar">
            <div class="crumb"><a href="{{ route('marketplace.index') }}"><x-icon name="chevron-left" /> Marketplace</a><x-icon name="chevron-right" class="i i-sm" /><b>{{ $collector->name }}</b></div>
            <div class="ms-auto d-flex gap-2">@include('partials.bell') @include('partials.account-menu')</div>
        </div>
    @endauth

    <section class="panel profile">
        <img class="avatar" src="{{ $collector->avatar_url }}" alt="">
        <div class="min-w-0 flex-grow-1">
            <h1>{{ $collector->name }}</h1>
            <p class="text-mist mb-0">{{ $collector->bio ?: ($isMe ? 'Add a short bio in your account settings.' : 'Collecting since '.$collector->created_at->format('F Y')) }}</p>
        </div>
        <dl class="profile-stats">
            <div><dt>Cards shown</dt><dd class="num">{{ $items->count() }}</dd></div>
            <div><dt>For sale</dt><dd class="num">{{ $listed }}</dd></div>
            <div><dt>Sold</dt><dd class="num">{{ $sold }}</dd></div>
        </dl>
        @if ($isMe)<a class="btn btn-outline-secondary" href="{{ route('account.edit') }}"><x-icon name="edit" />Edit profile</a>@endif
    </section>

    @if ($isMe)
        <div class="tip mb-4"><x-icon name="eye" class="i i-sm" /><span>This is what other collectors see. Only listed cards and cards with "Show on public profile" turned on appear here. Prices you paid stay private.</span></div>
    @endif

    @if ($items->isEmpty())
        <div class="empty">
            <span class="ic"><x-icon name="lock" class="i i-lg" /></span>
            <h3>No public cards yet</h3>
            <p>{{ $isMe ? 'Open a card in your vault, choose Edit, and turn on "Show on public profile".' : $collector->first_name.' keeps this collection private.' }}</p>
            <a class="btn btn-outline-secondary" href="{{ $isMe ? route('vault.index') : route('marketplace.index') }}">{{ $isMe ? 'Go to my vault' : 'Browse the marketplace' }}</a>
        </div>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 row-cols-xxl-5 g-3">
            @foreach ($items as $item)
                <div class="col">
                    <a class="tile" href="{{ $item->activeListing && ! $isMe ? route('marketplace.index', ['listing' => $item->activeListing->id, 'q' => $item->card->name]) : route('prices.show', ['card' => $item->card_id, 'grade' => $item->grade_key]) }}">
                        <div class="tile-media">
                            <x-card-visual :item="$item" />
                            @unless ($item->isGraded())<x-grade-badge :condition="$item->condition" class="corner" />@endunless
                            @if ($item->activeListing)<span class="pill pill-solid listed">For sale, {{ Format::money($item->activeListing->price, $item->activeListing->price < 100 ? 2 : 0) }}</span>@endif
                        </div>
                        <div class="tile-body">
                            <div class="tile-name">{{ $item->card->name }}</div>
                            <div class="tile-meta">{{ $item->grade_text }}, {{ $item->card->meta }}</div>
                            <div class="tile-foot"><span class="num">{{ $item->guide_price ? Format::money($item->guide_price) : 'No guide price' }}</span></div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endsection
