@php($me = auth()->user())
<div class="dropdown acct">
    <button class="btn p-0 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
        <img class="avatar" src="{{ $me->avatar_url }}" alt="">
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><span class="dropdown-item-text"><b class="fw-medium d-block">{{ $me->name }}</b><span class="text-mist fs-13">{{ $me->email }}</span></span></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="{{ route('collectors.show', $me) }}"><x-icon name="user" class="i i-sm" />Public profile</a></li>
        <li><a class="dropdown-item" href="{{ route('marketplace.index', ['tab' => 'mine']) }}"><x-icon name="tag" class="i i-sm" />My listings</a></li>
        <li><a class="dropdown-item" href="{{ route('account.edit') }}"><x-icon name="settings" class="i i-sm" />Account settings</a></li>
        <li><a class="dropdown-item" href="{{ route('help') }}"><x-icon name="info" class="i i-sm" />Help</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="dropdown-item"><x-icon name="logout" class="i i-sm" />Sign out</button>
            </form>
        </li>
    </ul>
</div>
