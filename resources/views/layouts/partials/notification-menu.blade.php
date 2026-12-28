<div class="ad-notif-head">
    <div class="ad-notif-head-title">
        <span>Notifications</span>
        @if ($unreadCount > 0)
            <span class="ad-notif-pill">{{ $unreadCount }} new</span>
        @endif
    </div>
    @if ($unreadCount > 0)
        <form action="{{ route('notifications.readAll') }}" method="POST" class="m-0">
            @csrf
            <button type="submit" class="ad-notif-mark-all" title="Mark all as read">
                <i class="bx bx-check-double" aria-hidden="true"></i>
                <span>Mark all read</span>
            </button>
        </form>
    @endif
</div>

<div class="ad-notif-list">
    @forelse ($notifications as $notification)
        @php
            $senderName = $notification->data['sender']['name'] ?? 'System';
            $senderInitial = mb_strtoupper(mb_substr(trim((string) $senderName), 0, 1)) ?: 'S';
            $notifCat = $notification->data['category'] ?? 'general';
            $catIconMap = [
                'promotion' => ['bx-purchase-tag-alt', 'is-promo'],
                'announcement' => ['bx-bullhorn', 'is-announce'],
                'order' => ['bx-shopping-bag', 'is-order'],
                'system' => ['bx-shield-quarter', 'is-system'],
            ];
            $catVisual = $catIconMap[$notifCat] ?? null;
        @endphp
        <div class="ad-notif-item" data-notification="{{ $notification->id }}" data-created="{{ $notification->created_at->timestamp }}" data-category="{{ $notifCat }}">
            <div class="ad-notif-avatar {{ $catVisual ? $catVisual[1] : '' }}" aria-hidden="true">
                @if ($catVisual)
                    <i class="bx {{ $catVisual[0] }}"></i>
                @else
                    <span>{{ $senderInitial }}</span>
                @endif
            </div>
            <div class="ad-notif-body">
                <div class="ad-notif-item-top">
                    @if ($notifCat === 'order' && str_starts_with($notification->data['action_url'] ?? '', url('/orders/show').'/'))
                        <a class="ad-notif-item-title" href="{{ $notification->data['action_url'] }}">{{ $notification->data['title'] }}</a>
                    @else
                        <span class="ad-notif-item-title">{{ $notification->data['title'] ?? 'Notification' }}</span>
                    @endif
                    <span class="ad-notif-unread-dot" title="Unread"></span>
                </div>
                <p class="ad-notif-item-msg">{{ \Illuminate\Support\Str::limit($notification->data['message'] ?? '', 95, '...') }}</p>
                <div class="ad-notif-item-meta">
                    <span>{{ $senderName }} · {{ $notification->created_at->diffForHumans() }}</span>
                    <form action="{{ route('notifications.markAsRead', $notification->id) }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="ad-notif-item-read" title="Mark as read">
                            <i class="bx bx-check"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="ad-notif-empty">
            <div class="ad-notif-empty-icon">
                <i class="bx bx-bell-off" aria-hidden="true"></i>
            </div>
            <p class="ad-notif-empty-title">All caught up</p>
            <p class="ad-notif-empty-sub">You have no unread notifications.</p>
        </div>
    @endforelse
</div>

<div class="ad-notif-footer">
    <a href="{{ route('notifications.index') }}" class="ad-notif-footer-link">
        <span>View all notifications</span>
        <i class="bx bx-chevron-right" aria-hidden="true"></i>
    </a>
    @can('manual_notification_management')
        <a href="{{ route('notifications.index', ['tab' => 'compose']) }}" class="ad-notif-footer-compose" title="Send notification">
            <i class="bx bx-send" aria-hidden="true"></i>
        </a>
    @endcan
</div>
