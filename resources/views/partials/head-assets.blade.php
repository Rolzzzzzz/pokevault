<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Poppins:wght@400;500;700&display=swap" rel="stylesheet">
@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    {{-- Bootstrap compiled by Vite from resources/sass (laravel/ui): npm run build / npm run dev --}}
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
@else
    {{-- Fallback so pages still render before "npm run build" has been run --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
@endif
<link rel="stylesheet" href="{{ asset('css/pokevault.css') }}?v={{ filemtime(public_path('css/pokevault.css')) }}">
