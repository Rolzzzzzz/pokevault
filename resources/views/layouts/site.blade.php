<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="A private vault, price guide and trade hub for graded and raw trading cards.">
    <meta property="og:image" content="{{ asset('images/banners/og-image.svg') }}">
    <title>@yield('title', 'Your graded cards, valued every week') | PokéVault</title>
    @include('partials.head-assets')
</head>
<body>
    <a class="skip-link" href="#content">Skip to content</a>
    @include('partials.site-nav')
    <div id="content">@yield('content')</div>
    @hasSection('no-footer') @else @include('partials.site-footer') @endif
    @stack('modals')
    <script src="{{ asset('js/pokevault.js') }}?v={{ filemtime(public_path('js/pokevault.js')) }}" defer></script>
</body>
</html>
