@php($routeName = request()->route()?->getName() ?? '')
<nav class="tabbar" aria-label="Main">
    <a href="{{ route('vault.index') }}" @class(['active' => in_array($routeName, ['vault.index', 'vault.show', 'vault.edit'])])><x-icon name="vault" class="i i-lg" />Vault</a>
    <a href="{{ route('marketplace.index') }}" @class(['active' => $routeName === 'marketplace.index' && request('tab') !== 'offers'])><x-icon name="store" class="i i-lg" />Market</a>
    <a href="{{ route('vault.create') }}" class="fab"><span><x-icon name="plus" class="i i-lg" /></span>Add</a>
    <a href="{{ route('marketplace.index', ['tab' => 'offers']) }}" @class(['active' => $routeName === 'marketplace.index' && request('tab') === 'offers'])>
        <span class="tab-ic"><x-icon name="trade" class="i i-lg" />@if ($sideCounts['offers'])<i class="dot"></i>@endif</span>Trades
    </a>
    <a href="{{ route('prices.index') }}" @class(['active' => str_starts_with($routeName, 'prices.')])><x-icon name="chart-line" class="i i-lg" />Prices</a>
</nav>
