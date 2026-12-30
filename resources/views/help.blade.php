@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('title', 'Help')
@section('mobile-title', 'Help')

@section('content')
    @php
        $topics = [
            'Your vault' => [
                ['How do I add a graded card?', 'Choose Add a card, pick PSA, BGS or CGC, type the cert number and press Look up. If we know the cert, the card, set and grade are filled in for you.'],
                ['How do I add a raw card?', 'Choose Add a card, set the grader to Raw, and search for the card by name. Pick it from the results, check the condition and type what you paid.'],
                ['Where does the value come from?', 'From completed sales. Each card has a separate price per grade, and every sale on PokéVault updates it. Until a card and grade has a sale, your vault counts it at the price you paid.'],
                ['What does a price alert do?', 'Set a value when you add or edit a card. When the card passes it, you get one notification. Change the value to start a new alert.'],
            ],
            'Buying, selling and trading' => [
                ['How do I sell a card?', 'Open the card in your vault and choose List for sale. You can change the price or cancel the listing at any time from My listings.'],
                ['How do offers work?', 'Press Make offer on a listing. Offer cash, a card from your vault, or both. The seller has 24, 48 or 72 hours to answer, and you can withdraw the offer until then.'],
                ['Do I pay real money?', 'No. PokéVault is a class project, so buying only moves the card between vaults and records the sale. No payment is taken.'],
                ['How does the wishlist help?', 'Add a card with the most you want to pay. You get a notification when someone lists it at or under that price.'],
            ],
        ];
    @endphp

    <div class="topbar">
        <div class="topbar-title"><h1>Help</h1><div class="sub">Short answers for the things collectors do most</div></div>
        @auth<div class="ms-auto d-flex gap-2">@include('partials.bell') @include('partials.account-menu')</div>@endauth
    </div>

    <div class="help">
        @foreach ($topics as $topic => $questions)
            <section class="panel">
                <h2>{{ $topic }}</h2>
                @foreach ($questions as [$question, $answer])
                    <details @if ($loop->first) open @endif><summary>{{ $question }}<x-icon name="chevron-down" /></summary><p>{{ $answer }}</p></details>
                @endforeach
            </section>
        @endforeach
        <section class="panel" id="privacy">
            <h2>Privacy</h2>
            <p>Your vault is private. Other collectors only see your name, avatar, bio, the cards you list, and cards where you turned on "Show on public profile". What you paid, your notes and where a card is stored are never shown to anyone else.</p>
        </section>
        <section class="panel" id="terms">
            <h2>Terms</h2>
            <p>PokéVault is a fan-made tool for a class project. Prices, cert numbers and sellers are sample data and are not financial advice. Card images belong to their owners. PokéVault is not affiliated with Nintendo, Creatures Inc. or The Pokémon Company.</p>
        </section>
    </div>
@endsection
