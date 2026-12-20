<x-layout title="Updates" narrow>
    @if ($unread)
        <x-slot:actions><form method="post" action="{{ route('notifications.read') }}">@csrf<button class="button secondary" type="submit">Mark all as read</button></form></x-slot>
    @endif
    <section class="panel">
        @forelse ($notifications as $notification)
            <a @class(['update-row', 'unread' => ! $notification->read_at]) href="{{ route('notifications.open', $notification->id) }}">
                <span class="update-dot" aria-hidden="true"></span>
                <span><strong>{{ $notification->data['message'] }}</strong><small>@unless ($notification->read_at)<span class="sr-only">Unread. </span>@endunless Request #{{ $notification->data['record_id'] }} &middot; {{ $notification->created_at->diffForHumans() }}</small></span>
                <span class="badge {{ Str::slug($notification->data['status']) }}">{{ $notification->data['status'] }}</span>
            </a>
        @empty
            <div class="empty"><h3>No updates yet</h3><p>You will be told here when a request is approved, rejected or returned.</p></div>
        @endforelse
        {{ $notifications->links('partials.pagination') }}
    </section>
</x-layout>
