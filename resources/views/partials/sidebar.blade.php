@php
    $routeName = request()->route()?->getName() ?? '';
    $tab = request('tab');
    $user = auth()->user();
    $inMarket = $routeName === 'marketplace.index';
@endphp
<aside class="sidebar d-none d-lg-flex">
    <a href="{{ route('landing') }}" class="sidebar-logo"><img src="{{ asset('images/brand/logo-full.svg') }}" alt="PokéVault"></a>
    <a href="{{ route('vault.create') }}" class="btn btn-primary w-100 mb-3"><x-icon name="plus" />Add a card</a>

    <nav class="side-nav" aria-label="Main">
        <a href="{{ route('vault.index') }}" @class(['active' => in_array($routeName, ['vault.index', 'vault.show', 'vault.edit']) && ! request('set')])>
            <x-icon name="vault" />My vault
        </a>
        <a href="{{ route('prices.index') }}" @class(['active' => str_starts_with($routeName, 'prices.')])>
            <x-icon name="chart-line" />Price guide
        </a>
        <a href="{{ route('marketplace.index') }}" @class(['active' => $inMarket && in_array($tab, [null, 'listings'], true)])>
            <x-icon name="store" />Marketplace
        </a>
        <a href="{{ route('marketplace.index', ['tab' => 'offers']) }}" @class(['active' => $inMarket && $tab === 'offers'])>
            <x-icon name="trade" />Trade offers
            @if ($sideCounts['offers'])<span class="count hot">{{ $sideCounts['offers'] }}</span>@endif
        </a>
        <a href="{{ route('marketplace.index', ['tab' => 'mine']) }}" @class(['active' => $inMarket && $tab === 'mine'])>
            <x-icon name="tag" />My listings
        </a>
        <a href="{{ route('marketplace.index', ['tab' => 'wishlist']) }}" @class(['active' => $inMarket && $tab === 'wishlist'])>
            <x-icon name="heart" />Wishlist
            @if ($sideCounts['wishlist'])<span class="count">{{ $sideCounts['wishlist'] }}</span>@endif
        </a>
    </nav>

    @if ($sideSets->isNotEmpty())
        <div class="side-title">Your sets</div>
        <nav class="side-nav" aria-label="Your sets">
            @foreach ($sideSets->take(6) as $sideSet)
                <a href="{{ route('vault.index', ['set' => $sideSet->slug]) }}" @class(['active' => $routeName === 'vault.index' && request('set') === $sideSet->slug])>
                    <img src="{{ asset('images/sets/'.($sideSet->symbol ?: 'set-genesis-vault.svg')) }}" class="i" alt=""><span class="text-truncate">{{ $sideSet->name }}</span>
                    <span class="count">{{ $sideSet->count }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <div class="flex-grow-1"></div>

    <nav class="side-nav" aria-label="Support">
        <a href="{{ route('help') }}" @class(['active' => $routeName === 'help'])><x-icon name="info" />Help</a>
    </nav>
    <a class="me" href="{{ route('account.edit') }}" title="Account settings">
        <img class="avatar" src="{{ $user->avatar_url }}" alt="">
        <span class="min-w-0"><b class="text-truncate">{{ $user->name }}</b><small>Account settings</small></span>
    </a>
</aside>
