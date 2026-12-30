{{-- Notification menu: latest five, unread first glance --}}
<div class="dropdown bell">
    <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
            aria-label="Notifications{{ $sideCounts['unread'] ? ', '.$sideCounts['unread'].' unread' : '' }}">
        <x-icon name="bell" />@if ($sideCounts['unread'])<i class="dot"></i>@endif
    </button>
    <div class="dropdown-menu dropdown-menu-end bell-menu">
        <div class="bell-h">
            <b>Notifications</b>
            @if ($sideCounts['unread'])
                <form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="link-btn">Mark all as read</button></form>
            @endif
        </div>
        @forelse ($bellItems as $note)
            @include('partials.notification', ['note' => $note])
        @empty
            <p class="text-mist fs-14 px-3 py-3 mb-0">Nothing yet. Offers, sales and price alerts show up here.</p>
        @endforelse
        <a class="bell-all" href="{{ route('notifications.index') }}">See all notifications</a>
    </div>
</div>
