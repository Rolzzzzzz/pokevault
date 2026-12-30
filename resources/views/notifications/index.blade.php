@extends('layouts.app')

@section('title', 'Notifications')
@section('mobile-title', 'Notifications')

@section('content')
    <div class="topbar">
        <div class="topbar-title"><h1>Notifications</h1><div class="sub">Offers, sales, price alerts and wishlist matches</div></div>
        <div class="ms-auto d-flex gap-2">@include('partials.bell') @include('partials.account-menu')</div>
    </div>

    @if ($notifications->isEmpty())
        <div class="empty">
            <span class="ic"><x-icon name="bell" class="i i-lg" /></span>
            <h3>Nothing here yet</h3>
            <p>Set a price alert on a card or add one to your wishlist, and we'll tell you when something happens.</p>
            <a class="btn btn-outline-secondary" href="{{ route('prices.index') }}">Browse the price guide</a>
        </div>
    @else
        <div class="panel note-list">
            <div class="panel-h">
                <h3>Latest</h3>
                @if (auth()->user()->unreadNotifications()->exists())
                    <form class="act" method="POST" action="{{ route('notifications.read') }}">@csrf<button class="link-btn">Mark all as read</button></form>
                @endif
            </div>
            @foreach ($notifications as $note)
                @include('partials.notification', ['note' => $note])
            @endforeach
        </div>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
@endsection
