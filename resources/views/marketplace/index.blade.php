@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('title', 'Marketplace')
@section('mobile-title', 'Marketplace')

@section('content')
    @php
        $tabs = [
            'listings' => ['store', 'Listings', 0],
            'offers' => ['trade', 'Trade offers', $incoming->count()],
            'wishlist' => ['heart', 'Wishlist', $wishlist->count()],
            'mine' => ['tag', 'My listings', $mine->count()],
        ];
    @endphp

    @include('partials.topbar', [
        'title' => 'Marketplace',
        'sub' => $listings->total().' '.Str::plural('card', $listings->total()).' for sale',
        'action' => route('marketplace.index'),
        'placeholder' => 'Search listings or sellers',
    ])

    @if ($tab === 'listings' && ! request()->hasAny(['q', 'set', 'grader', 'max', 'listing', 'page']))
        <div class="promo">
            <h2>30th Celebration is now in the price guide</h2>
            <p>Track, buy and trade every card from the anniversary set.</p>
            <a href="{{ route('marketplace.index', ['set' => '30th-celebration']) }}" class="btn btn-primary btn-sm">Browse 30th Celebration</a>
        </div>
    @endif

    @auth
    <ul class="nav nav-underline mb-4">
        @foreach ($tabs as $key => $t)
            <li class="nav-item">
                <a @class(['nav-link', 'active' => $tab === $key]) href="{{ route('marketplace.index', ['tab' => $key]) }}">
                    <x-icon :name="$t[0]" class="i i-sm" />{{ $t[1] }}
                    @if ($t[2])<span @class(['count', 'hot' => $key === 'offers' && $incoming->count()])>{{ $t[2] }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
    @endauth

    @if ($tab === 'listings')
        @include('marketplace.partials.listings')
    @elseif ($tab === 'offers')
        @include('marketplace.partials.offers')
    @elseif ($tab === 'wishlist')
        @include('marketplace.partials.wishlist')
    @else
        @include('marketplace.partials.mine')
    @endif
@endsection

@auth
    @push('modals')
        @include('marketplace.partials.offer-modal')
    @endpush
@endauth
