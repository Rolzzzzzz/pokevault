{{-- Marketplace, price guide, collector and help pages for visitors who are not signed in --}}
<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | PokéVault</title>
    @include('partials.head-assets')
</head>
<body>
    <a class="skip-link" href="#content">Skip to content</a>
    @include('partials.site-nav')
    <main class="container guest-main" id="content">
        @include('partials.flash')
        @yield('content')
    </main>
    @include('partials.site-footer')
    @stack('modals')
    <script src="{{ asset('js/pokevault.js') }}?v={{ filemtime(public_path('js/pokevault.js')) }}" defer></script>
</body>
</html>
