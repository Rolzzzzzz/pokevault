<header class="container site-nav">
    <a href="{{ route('landing') }}"><img class="logo" src="{{ asset('images/brand/logo-full.svg') }}" alt="PokéVault"></a>
    <nav class="links d-none d-lg-flex" aria-label="Main">
        <a href="{{ route('marketplace.index') }}" @class(['active' => request()->routeIs('marketplace.*')])>Marketplace</a>
        <a href="{{ route('prices.index') }}" @class(['active' => request()->routeIs('prices.*')])>Price guide</a>
        <a href="{{ route('landing') }}#how">How it works</a>
        <a href="{{ route('help') }}" @class(['active' => request()->routeIs('help')])>Help</a>
    </nav>
    <div class="ms-auto d-flex gap-2 align-items-center">
        @auth
            <a href="{{ route('vault.index') }}" class="btn btn-primary"><x-icon name="vault" />Open my vault</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-quiet">Sign in</a>
            <a href="{{ route('register') }}" class="btn btn-primary d-none d-sm-inline-flex">Create your vault</a>
        @endauth
        <div class="dropdown d-lg-none">
            <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu"><x-icon name="menu" /></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('marketplace.index') }}">Marketplace</a></li>
                <li><a class="dropdown-item" href="{{ route('prices.index') }}">Price guide</a></li>
                <li><a class="dropdown-item" href="{{ route('landing') }}#how">How it works</a></li>
                <li><a class="dropdown-item" href="{{ route('help') }}">Help</a></li>
                @guest
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('register') }}">Create your vault</a></li>
                @endguest
            </ul>
        </div>
    </div>
</header>
