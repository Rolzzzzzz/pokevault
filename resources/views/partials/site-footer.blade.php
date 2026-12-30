<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <img src="{{ asset('images/brand/logo-full.svg') }}" style="height:32px" alt="PokéVault">
                <p class="text-mist mt-3 fs-14" style="max-width:24em">A private vault and price guide for graded and raw trading cards.</p>
            </div>
            <div class="col-4 col-lg-2"><h4>Product</h4><ul><li><a href="{{ route('vault.index') }}">Vault</a></li><li><a href="{{ route('marketplace.index') }}">Marketplace</a></li><li><a href="{{ route('prices.index') }}">Price guide</a></li></ul></div>
            <div class="col-4 col-lg-2"><h4>Collectors</h4><ul><li><a href="{{ route('landing') }}#how">How it works</a></li><li><a href="{{ route('landing') }}#sold">Recent sales</a></li><li><a href="{{ route('register') }}">Create a vault</a></li></ul></div>
            <div class="col-4 col-lg-3"><h4>Support</h4><ul><li><a href="{{ route('help') }}">Help</a></li><li><a href="{{ route('help') }}#privacy">Privacy</a></li><li><a href="{{ route('help') }}#terms">Terms</a></li></ul></div>
        </div>
        <div class="legal">
            <span>© {{ date('Y') }} PokéVault. A fan-made collector tool for a class project.</span>
            <span>Card images belong to their owners. Not affiliated with Nintendo, Creatures Inc. or The Pokémon Company.</span>
        </div>
    </div>
</footer>
