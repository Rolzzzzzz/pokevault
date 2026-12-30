<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'My vault') | PokéVault</title>
    @include('partials.head-assets')
</head>
<body>
    <a class="skip-link" href="#content">Skip to content</a>
    <div class="app">
        @include('partials.sidebar')

        <main class="main" id="content">
            @include('partials.mobile-bar')
            @include('partials.flash')
            @yield('content')
        </main>
    </div>

    @include('partials.tabbar')
    @stack('modals')
    @include('partials.confirm-modal')
    <script src="{{ asset('js/pokevault.js') }}?v={{ filemtime(public_path('js/pokevault.js')) }}" defer></script>
</body>
</html>
