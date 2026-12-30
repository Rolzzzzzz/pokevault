<div class="mbar">
    @hasSection('mbar-left')
        @yield('mbar-left')
    @else
        <a href="{{ route('vault.index') }}"><img src="{{ asset('images/brand/logo-mark.svg') }}" height="32" alt="PokéVault"></a>
    @endif
    <span class="mbar-title">@yield('mobile-title')</span>
    <div class="ms-auto d-flex gap-2 align-items-center">
        @yield('mbar-right')
        @include('partials.bell')
        @include('partials.account-menu')
    </div>
</div>
