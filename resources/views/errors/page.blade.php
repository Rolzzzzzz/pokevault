{{-- Stand-alone on purpose: error pages must render without a session or database --}}
<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | PokéVault</title>
    @include('partials.head-assets')
</head>
<body>
    <main class="error-page">
        <a href="{{ url('/') }}"><img src="{{ asset('images/brand/logo-full.svg') }}" height="36" alt="PokéVault"></a>
        <img class="art" src="{{ asset('images/slabs/slab-frame-empty.svg') }}" alt="">
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a class="btn btn-primary" href="{{ url('/vault') }}">Go to my vault</a>
            <a class="btn btn-outline-secondary" href="{{ url('/') }}">Home</a>
        </div>
        <small class="text-faint">Error {{ $code }}</small>
    </main>
</body>
</html>
