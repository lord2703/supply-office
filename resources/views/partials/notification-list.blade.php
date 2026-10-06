{{-- Notification list for the Notifications page (both portals).
     Params: $notifications (paginator), $accent (portal colour). --}}
<ul class="notif-page-list" style="--accent: {{ $accent }}">
    @forelse($notifications as $n)
    <li class="notif-page-item {{ $n->is_read ? '' : 'unread' }}">
        <a href="{{ route('notifications.open', $n) }}" class="notif-page-link">
            <span class="notif-page-icon" style="background: {{ $n->color }}20; color: {{ $n->color }}" aria-hidden="true">
                <i class="{{ $n->icon }}"></i>
            </span>
            <span class="notif-page-body">
                <span class="notif-page-title">
                    {{ $n->title }}
                    @unless($n->is_read)<span class="notif-page-new">New</span>@endunless
                </span>
                <span class="notif-page-msg">{{ $n->message }}</span>
                <span class="notif-page-time">
                    {{ $n->created_at->format('M d, Y h:i A') }} · {{ $n->created_at->diffForHumans() }}
                </span>
            </span>
        </a>
    </li>
    @empty
    <li class="notif-page-empty">
        <i class="fas fa-bell-slash" aria-hidden="true"></i>
        <p>No notifications yet.</p>
    </li>
    @endforelse
</ul>

@if($notifications->hasPages())
    <div class="notif-page-pagination">{{ $notifications->links() }}</div>
@endif
