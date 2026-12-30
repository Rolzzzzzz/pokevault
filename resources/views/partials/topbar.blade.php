{{-- Page header: title, search, notifications, account menu. On phones only the search shows (title and menus are in the mobile bar). --}}
<div class="topbar has-search">
    <div class="topbar-title min-w-0">
        <h1>{{ $title }}</h1>
        @if (! empty($sub))<div class="sub">{{ $sub }}</div>@endif
    </div>
    <form class="search" action="{{ $action ?? route('vault.index') }}" method="GET" role="search">
        <x-icon name="search" />
        <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder ?? 'Search cards, sets or certs' }}" aria-label="Search">
        {{-- Keep the active filters while searching --}}
        @foreach (request()->only(['tab', 'set', 'rarity', 'grader', 'type', 'max', 'sort']) as $filter => $filterValue)
            @if (is_string($filterValue) && $filterValue !== '')<input type="hidden" name="{{ $filter }}" value="{{ $filterValue }}">@endif
        @endforeach
    </form>
    @auth
        @include('partials.bell')
        @include('partials.account-menu')
    @endauth
</div>
