<a @class(['note', 'unread' => ! $note->read_at]) href="{{ route('notifications.open', $note->id) }}">
    <span class="ic"><x-icon :name="$note->data['icon'] ?? 'bell'" class="i i-sm" /></span>
    <span class="min-w-0">
        <b>{{ $note->data['title'] ?? 'Notification' }}</b>
        <span class="body">{{ $note->data['body'] ?? '' }}</span>
        <small>{{ $note->created_at->diffForHumans() }}{{ $note->read_at ? '' : ', unread' }}</small>
    </span>
</a>
