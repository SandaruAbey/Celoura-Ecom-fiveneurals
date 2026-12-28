@push('title')
    Notifications
@endpush

@php
    $tabUrl = fn (string $key) => route('notifications.index', ['tab' => $key]);
    $oldTarget = old('target_type', 'role');
    $oldChannel = old('channel', 'both');
    $oldCategory = old('category', 'promotion');
    $oldDeliveryMode = old('delivery_mode', 'now');
    $oldRoles = (array) old('roles', []);
    $oldUsers = array_map('intval', (array) old('users', []));
    $logsFiltered = $logSearch !== '' || $logStatus !== '' || $logChannel !== '' || $logCategory !== '';
    $inboxFiltered = $inboxSearch !== '' || $inboxFilter !== 'all';
    $avatarTints = ['#FDE2CF', '#E0E7FF', '#DCFCE7', '#FEF3C7', '#F3E8FF', '#E0F2FE'];
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Notifications</h1>
                <p class="adm-page-sub">
                    @if ($canViewInbox)
                        {{ number_format($unreadTotal) }} unread {{ Str::plural('notification', $unreadTotal) }}
                    @endif
                    @if ($canViewInbox && $canViewLogs)
                        ·
                    @endif
                    @if ($canViewLogs)
                        {{ number_format($logStats['sent']) }} sent, {{ number_format($logStats['queued']) }} queued, {{ number_format($logStats['failed']) }} failed
                    @endif
                </p>
            </div>
            <div class="adm-page-actions">
                @if ($tab === 'logs' && $canViewLogs)
                    <a href="{{ route('notifications.export', array_merge(request()->query(), ['scope' => 'logs'])) }}" class="btn btn-secondary">
                        <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                    </a>
                @elseif ($tab === 'inbox' && $canViewInbox)
                    <a href="{{ route('notifications.export', array_merge(request()->query(), ['scope' => 'inbox'])) }}" class="btn btn-secondary">
                        <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                    </a>
                @endif
                @if ($tab === 'inbox' && $canViewInbox && $unreadTotal > 0)
                    <form action="{{ route('notifications.readAll') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-secondary">
                            <i class="bx bx-check-double me-1" aria-hidden="true"></i>Mark all read
                        </button>
                    </form>
                @endif
                @if ($canSendManual && $tab !== 'compose')
                    <a href="{{ $tabUrl('compose') }}" class="btn btn-primary">
                        <i class="bx bx-send me-1" aria-hidden="true"></i>Send notification
                    </a>
                @endif
            </div>
        </header>

        {{-- Permission-guarded Navigation Tabs --}}
        <nav class="adm-tabs" aria-label="Notification sections">
            @if ($canViewInbox)
                <a href="{{ $tabUrl('inbox') }}" @class(['is-active' => $tab === 'inbox']) @if ($tab === 'inbox') aria-current="page" @endif>
                    <i class="bx bx-bell" aria-hidden="true"></i>
                    <span>Inbox</span>
                    @if ($unreadTotal > 0)
                        <span class="adm-tab-count">{{ number_format($unreadTotal) }}</span>
                    @endif
                </a>
            @endif

            @if ($canSendManual)
                <a href="{{ $tabUrl('compose') }}" @class(['is-active' => $tab === 'compose']) @if ($tab === 'compose') aria-current="page" @endif>
                    <i class="bx bx-send" aria-hidden="true"></i>
                    <span>Send Notification</span>
                </a>
            @endif

            @if ($canViewLogs)
                <a href="{{ $tabUrl('logs') }}" @class(['is-active' => $tab === 'logs']) @if ($tab === 'logs') aria-current="page" @endif>
                    <i class="bx bx-list-check" aria-hidden="true"></i>
                    <span>Delivery &amp; Queue Logs</span>
                    <span class="adm-tab-count">{{ number_format($logStats['total']) }}</span>
                    @if ($logStats['failed'] > 0)
                        <span class="adm-tab-alert-dot" title="{{ $logStats['failed'] }} failed"></span>
                    @endif
                </a>
            @endif
        </nav>

        {{-- TAB 1: INBOX --}}
        @if ($tab === 'inbox' && $canViewInbox)
            <section class="card adm-panel" aria-label="Notification inbox">
                <form class="adm-toolbar" method="GET" action="{{ route('notifications.index') }}" role="search">
                    <input type="hidden" name="tab" value="inbox">
                    <div class="adm-search">
                        <label class="visually-hidden" for="inboxSearch">Search inbox</label>
                        <i class="bx bx-search" aria-hidden="true"></i>
                        <input class="form-control" type="search" id="inboxSearch" name="inbox_search" value="{{ $inboxSearch }}" placeholder="Search title or message">
                    </div>
                    <div class="adm-filter">
                        <label class="visually-hidden" for="inboxFilter">Filter</label>
                        <select class="form-select" id="inboxFilter" name="inbox_filter">
                            <option value="all" @selected($inboxFilter === 'all')>All notifications</option>
                            <option value="unread" @selected($inboxFilter === 'unread')>Unread only</option>
                        </select>
                    </div>
                    <button class="btn btn-secondary" type="submit">Search</button>
                    @if ($inboxFiltered)
                        <a class="btn btn-link adm-clear" href="{{ $tabUrl('inbox') }}">Clear</a>
                    @endif
                </form>

                @if ($notifications->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table adm-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Notification</th>
                                    <th scope="col" class="adm-hide-md">From</th>
                                    <th scope="col" class="adm-hide-sm">Status</th>
                                    <th scope="col" class="adm-hide-md">Received</th>
                                    <th scope="col" class="text-end"><span class="visually-hidden">Action</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($notifications as $notification)
                                    @php
                                        $data = $notification->data ?? [];
                                        $senderName = $data['sender']['name'] ?? 'System';
                                        $senderInitial = mb_strtoupper(mb_substr(trim((string) $senderName), 0, 1)) ?: 'S';
                                        $tint = $avatarTints[crc32($senderName) % count($avatarTints)];
                                        $categoryKey = $data['category'] ?? 'general';
                                        $categoryLabel = \App\Models\NotificationLog::CATEGORIES[$categoryKey] ?? ucfirst($categoryKey);
                                        $isUnread = is_null($notification->read_at);
                                    @endphp
                                    <tr @class(['adm-notif-row-unread' => $isUnread])>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <span class="fw-semibold text-dark">{{ $data['title'] ?? 'Notification' }}</span>
                                                    <span class="adm-cat-chip is-{{ $categoryKey }}">{{ $categoryLabel }}</span>
                                                </div>
                                                <div class="text-muted text-wrap" style="max-width: 480px; font-size: 13px;">
                                                    {{ $data['message'] ?? '' }}
                                                </div>
                                                @if (! empty($data['action_url']))
                                                    <div class="mt-1">
                                                        <a href="{{ $data['action_url'] }}" class="adm-inline-cta">
                                                            <span>{{ $data['action_text'] ?? 'Open link' }}</span>
                                                            <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="adm-hide-md text-nowrap">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="adm-avatar-initial" style="background-color: {{ $tint }}; color: #17171A;">{{ $senderInitial }}</span>
                                                <span>{{ $senderName }}</span>
                                            </div>
                                        </td>
                                        <td class="adm-hide-sm text-nowrap">
                                            @if ($isUnread)
                                                <span class="badge bg-primary">Unread</span>
                                            @else
                                                <span class="badge bg-secondary">Read</span>
                                            @endif
                                        </td>
                                        <td class="adm-hide-md text-nowrap text-muted" title="{{ $notification->created_at->format('j M Y, g:i A') }}">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @if ($isUnread)
                                                <form action="{{ route('notifications.markAsRead', $notification->id) }}" method="POST" class="d-inline m-0">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-secondary" title="Mark as read">
                                                        <i class="bx bx-check me-1" aria-hidden="true"></i>Mark read
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted" style="font-size: 12px;">Read</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($notifications->hasPages())
                        <div class="adm-pager">
                            {{ $notifications->links() }}
                        </div>
                    @endif
                @else
                    <div class="adm-empty">
                        <span class="adm-empty-icon"><i class="bx bx-bell-off" aria-hidden="true"></i></span>
                        <p class="mb-1 fw-medium text-dark">
                            {{ $inboxFiltered ? 'No notifications match your filter.' : 'Your inbox is all caught up.' }}
                        </p>
                        <p class="text-muted mb-0" style="font-size: 13px;">
                            {{ $inboxFiltered ? 'Try clearing your search or switching to all notifications.' : 'New order alerts, system updates, and custom messages will appear here.' }}
                        </p>
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 2: COMPOSE & SEND CUSTOM NOTIFICATION (ROLE-WISE / USER-WISE / EMAIL / PUSH / BOTH) --}}
        @if ($tab === 'compose' && $canSendManual)
            <form action="{{ route('notifications.send') }}" method="POST" id="notificationComposeForm">
                @csrf
                <div class="adm-form-grid">
                    <div class="adm-form-main">
                        {{-- Audience Card --}}
                        <section class="card adm-panel">
                            <div class="adm-panel-head mb-3">
                                <div>
                                    <h2 class="adm-panel-title">1. Choose Audience</h2>
                                    <p class="text-muted mb-0" style="font-size: 13px;">Target recipients by role, specific users, or broadcast to everyone.</p>
                                </div>
                            </div>

                            <div class="adm-choice-grid mb-3" role="radiogroup" aria-label="Target audience">
                                <label class="adm-choice-card">
                                    <input type="radio" name="target_type" value="role" @checked($oldTarget === 'role')>
                                    <span class="adm-choice-inner">
                                        <span class="adm-choice-icon"><i class="bx bx-shield-quarter"></i></span>
                                        <span class="adm-choice-title">By Role</span>
                                        <span class="adm-choice-desc">Target one or more roles</span>
                                    </span>
                                </label>
                                <label class="adm-choice-card">
                                    <input type="radio" name="target_type" value="user" @checked($oldTarget === 'user')>
                                    <span class="adm-choice-inner">
                                        <span class="adm-choice-icon"><i class="bx bx-user"></i></span>
                                        <span class="adm-choice-title">Specific Users</span>
                                        <span class="adm-choice-desc">Pick individual accounts</span>
                                    </span>
                                </label>
                                <label class="adm-choice-card">
                                    <input type="radio" name="target_type" value="all" @checked($oldTarget === 'all')>
                                    <span class="adm-choice-inner">
                                        <span class="adm-choice-icon"><i class="bx bx-globe"></i></span>
                                        <span class="adm-choice-title">All Users</span>
                                        <span class="adm-choice-desc">{{ number_format($totalActiveUsers) }} active accounts</span>
                                    </span>
                                </label>
                            </div>

                            {{-- Role-wise selector (uses role names, never role IDs) --}}
                            <div id="targetRolesBlock" class="adm-target-block" @style(['display: none;' => $oldTarget !== 'role'])>
                                <label class="form-label fw-medium mb-2">Select Roles</label>
                                <div class="adm-role-pills">
                                    @foreach ($roles as $role)
                                        <label class="adm-role-pill">
                                            <input type="checkbox" name="roles[]" value="{{ $role->name }}" @checked(in_array($role->name, $oldRoles, true))>
                                            <span class="adm-role-pill-box">
                                                <span class="adm-role-pill-name">{{ ucwords(str_replace(['_', '-'], ' ', $role->name)) }}</span>
                                                <span class="adm-role-pill-count">{{ number_format($role->users_count) }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('roles')
                                    <div class="text-danger mt-2" style="font-size: 12.5px;">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- User-wise selector --}}
                            <div id="targetUsersBlock" class="adm-target-block" @style(['display: none;' => $oldTarget !== 'user'])>
                                <label class="form-label fw-medium" for="selectNotificationUsers">Select Recipients</label>
                                <select id="selectNotificationUsers" class="form-select select2" name="users[]" multiple data-placeholder="Search by name or email...">
                                    @foreach ($users as $recipient)
                                        <option value="{{ $recipient->id }}" @selected(in_array((int) $recipient->id, $oldUsers, true))>
                                            {{ $recipient->name }} ({{ $recipient->email }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('users')
                                    <div class="text-danger mt-2" style="font-size: 12.5px;">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- All users notice --}}
                            <div id="targetAllBlock" class="adm-target-block" @style(['display: none;' => $oldTarget !== 'all'])>
                                <div class="adm-info-callout">
                                    <i class="bx bx-info-circle" aria-hidden="true"></i>
                                    <span>This will broadcast to all <strong>{{ number_format($totalActiveUsers) }}</strong> active (non-blocked) users in the system.</span>
                                </div>
                            </div>
                        </section>

                        {{-- Channel & Message Card --}}
                        <section class="card adm-panel">
                            <div class="adm-panel-head mb-3">
                                <div>
                                    <h2 class="adm-panel-title">2. Channel &amp; Message</h2>
                                    <p class="text-muted mb-0" style="font-size: 13px;">Choose how to deliver your promotion, announcement, or alert.</p>
                                </div>
                            </div>

                            <div class="adm-choice-grid mb-4" role="radiogroup" aria-label="Delivery channel">
                                <label class="adm-choice-card">
                                    <input type="radio" name="channel" value="email" @checked($oldChannel === 'email')>
                                    <span class="adm-choice-inner">
                                        <span class="adm-choice-icon is-blue"><i class="bx bx-envelope"></i></span>
                                        <span class="adm-choice-title">Email Only</span>
                                        <span class="adm-choice-desc">Styled email via SMTP</span>
                                    </span>
                                </label>
                                <label class="adm-choice-card">
                                    <input type="radio" name="channel" value="push" @checked($oldChannel === 'push')>
                                    <span class="adm-choice-inner">
                                        <span class="adm-choice-icon is-purple"><i class="bx bx-bell"></i></span>
                                        <span class="adm-choice-title">System Push</span>
                                        <span class="adm-choice-desc">In-app bell &amp; inbox</span>
                                    </span>
                                </label>
                                <label class="adm-choice-card">
                                    <input type="radio" name="channel" value="both" @checked($oldChannel === 'both')>
                                    <span class="adm-choice-inner">
                                        <span class="adm-choice-icon is-orange"><i class="bx bx-broadcast"></i></span>
                                        <span class="adm-choice-title">Email &amp; Push</span>
                                        <span class="adm-choice-desc">Send on both channels</span>
                                    </span>
                                </label>
                            </div>
                            @error('channel')
                                <div class="text-danger mb-3" style="font-size: 12.5px;">{{ $message }}</div>
                            @enderror

                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <label class="form-label fw-medium" for="notifCategory">Reason / Category</label>
                                    <select id="notifCategory" name="category" class="form-select">
                                        @foreach (\App\Models\NotificationLog::CATEGORIES as $catKey => $catLabel)
                                            <option value="{{ $catKey }}" @selected($oldCategory === $catKey)>{{ $catLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-8">
                                    <label class="form-label fw-medium" for="notifTitle">Title / Email Subject <span class="text-danger">*</span></label>
                                    <input type="text" id="notifTitle" name="title" class="form-control @error('title') is-invalid @enderror"
                                        value="{{ old('title') }}" placeholder="e.g., Monsoon Spice Sale — 20% Off Everything" required maxlength="255">
                                    @error('title')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-medium" for="notifMessage">Message Body <span class="text-danger">*</span></label>
                                    <textarea id="notifMessage" name="message" rows="5" class="form-control @error('message') is-invalid @enderror"
                                        placeholder="Write your promotion details, coupon code, or announcement..." required maxlength="5000">{{ old('message') }}</textarea>
                                    @error('message')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label fw-medium" for="notifActionText">Action Button Label <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="text" id="notifActionText" name="action_text" class="form-control @error('action_text') is-invalid @enderror"
                                        value="{{ old('action_text') }}" placeholder="e.g., Shop Now" maxlength="100">
                                    @error('action_text')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-12 col-md-7">
                                    <label class="form-label fw-medium" for="notifActionUrl">Action Link URL <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="text" id="notifActionUrl" name="action_url" class="form-control @error('action_url') is-invalid @enderror"
                                        value="{{ old('action_url') }}" placeholder="e.g., / or https://yourstore.com/offers" maxlength="500">
                                    @error('action_url')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </section>
                    </div>

                    {{-- Side Column: Delivery Mode + Live Preview --}}
                    <div class="adm-form-side">
                        <section class="card adm-panel">
                            <h2 class="adm-panel-title mb-3">Delivery Mode</h2>
                            <div class="d-flex flex-column gap-2 mb-3">
                                <label class="adm-mode-option">
                                    <input type="radio" name="delivery_mode" value="now" @checked($oldDeliveryMode === 'now')>
                                    <div>
                                        <div class="fw-medium text-dark" style="font-size: 13.5px;">Send immediately</div>
                                        <div class="text-muted" style="font-size: 12px;">Dispatches right away and logs Sent / Failed status.</div>
                                    </div>
                                </label>
                                <label class="adm-mode-option">
                                    <input type="radio" name="delivery_mode" value="queue" @checked($oldDeliveryMode === 'queue')>
                                    <div>
                                        <div class="fw-medium text-dark" style="font-size: 13.5px;">Queue in background</div>
                                        <div class="text-muted" style="font-size: 12px;">Adds to the queue table (best for large broadcasts).</div>
                                    </div>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bx bx-send me-1" aria-hidden="true"></i>Send Notification
                            </button>
                        </section>

                        <section class="card adm-panel">
                            <h2 class="adm-panel-title mb-3">Live Preview</h2>
                            <div class="adm-preview-box">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="adm-cat-chip is-promotion" id="previewCategory">Promotion</span>
                                    <span class="text-muted" style="font-size: 11.5px;" id="previewChannelLabel">Email &amp; Push</span>
                                </div>
                                <div class="fw-semibold text-dark mb-1" style="font-size: 14.5px;" id="previewTitle">Your notification title</div>
                                <div class="text-muted" style="font-size: 13px; white-space: pre-line; line-height: 1.5;" id="previewMessage">Write your message on the left to preview how recipients will see it.</div>
                                <div class="mt-3 d-none" id="previewCtaWrap">
                                    <span class="adm-preview-cta" id="previewCtaText">Learn more</span>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </form>
        @endif

        {{-- TAB 3: DELIVERY & QUEUE LOGS GRID (SENT / QUEUED / FAILED / RESEND) --}}
        @if ($tab === 'logs' && $canViewLogs)
            {{-- 4 KPI Metric Cards --}}
            <section class="adm-kpis" aria-label="Notification delivery summary">
                <a href="{{ route('notifications.index', ['tab' => 'logs']) }}" class="adm-kpi-card text-decoration-none">
                    <div class="adm-kpi-top">
                        <div class="adm-kpi-title-wrap">
                            <span class="adm-kpi-icon-box" style="background: #F3EDFF; color: #7C3AED;">
                                <i class="bx bx-paper-plane" aria-hidden="true"></i>
                            </span>
                            <span class="adm-kpi-title">Total Dispatched</span>
                        </div>
                        <i class="bx bx-right-top-arrow-circle text-muted" aria-hidden="true"></i>
                    </div>
                    <div class="adm-kpi-bottom">
                        <div class="adm-kpi-metric-wrap">
                            <span class="adm-kpi-value">{{ number_format($logStats['total']) }}</span>
                            <span class="text-muted" style="font-size: 12px;">All channels combined</span>
                        </div>
                    </div>
                </a>

                <a href="{{ route('notifications.index', ['tab' => 'logs', 'status' => 'sent']) }}" class="adm-kpi-card text-decoration-none">
                    <div class="adm-kpi-top">
                        <div class="adm-kpi-title-wrap">
                            <span class="adm-kpi-icon-box" style="background: #E8F7EE; color: #15803D;">
                                <i class="bx bx-check-circle" aria-hidden="true"></i>
                            </span>
                            <span class="adm-kpi-title">Sent</span>
                        </div>
                        <i class="bx bx-right-top-arrow-circle text-muted" aria-hidden="true"></i>
                    </div>
                    <div class="adm-kpi-bottom">
                        <div class="adm-kpi-metric-wrap">
                            <span class="adm-kpi-value">{{ number_format($logStats['sent']) }}</span>
                            <span class="text-muted" style="font-size: 12px;">Delivered successfully</span>
                        </div>
                    </div>
                </a>

                <a href="{{ route('notifications.index', ['tab' => 'logs', 'status' => 'queued']) }}" class="adm-kpi-card text-decoration-none">
                    <div class="adm-kpi-top">
                        <div class="adm-kpi-title-wrap">
                            <span class="adm-kpi-icon-box" style="background: rgba(242, 107, 29, 0.12); color: #F26B1D;">
                                <i class="bx bx-time-five" aria-hidden="true"></i>
                            </span>
                            <span class="adm-kpi-title">Queued</span>
                        </div>
                        <i class="bx bx-right-top-arrow-circle text-muted" aria-hidden="true"></i>
                    </div>
                    <div class="adm-kpi-bottom">
                        <div class="adm-kpi-metric-wrap">
                            <span class="adm-kpi-value">{{ number_format($logStats['queued']) }}</span>
                            <span class="text-muted" style="font-size: 12px;">Waiting for delivery</span>
                        </div>
                    </div>
                </a>

                <a href="{{ route('notifications.index', ['tab' => 'logs', 'status' => 'failed']) }}" class="adm-kpi-card text-decoration-none">
                    <div class="adm-kpi-top">
                        <div class="adm-kpi-title-wrap">
                            <span class="adm-kpi-icon-box" style="background: #FEE2E2; color: #DC2626;">
                                <i class="bx bx-error-circle" aria-hidden="true"></i>
                            </span>
                            <span class="adm-kpi-title">Failed</span>
                        </div>
                        <i class="bx bx-right-top-arrow-circle text-muted" aria-hidden="true"></i>
                    </div>
                    <div class="adm-kpi-bottom">
                        <div class="adm-kpi-metric-wrap">
                            <span class="adm-kpi-value">{{ number_format($logStats['failed']) }}</span>
                            <span class="text-muted" style="font-size: 12px;">Available to resend</span>
                        </div>
                    </div>
                </a>
            </section>

            <section class="card adm-panel" aria-label="Notification delivery logs">
                @if ($canResend && ($logStats['failed'] > 0 || $logStats['queued'] > 0))
                    <div class="adm-logs-bulk-bar">
                        <span class="text-muted" style="font-size: 13px;">
                            <i class="bx bx-bolt-circle me-1" aria-hidden="true"></i>Quick Queue Actions
                        </span>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($logStats['queued'] > 0)
                                <form action="{{ route('notifications.logs.processQueued') }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-secondary">
                                        <i class="bx bx-play-circle me-1" aria-hidden="true"></i>Process queued now ({{ number_format($logStats['queued']) }})
                                    </button>
                                </form>
                            @endif
                            @if ($logStats['failed'] > 0)
                                <form action="{{ route('notifications.logs.resendFailed') }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="bx bx-refresh me-1" aria-hidden="true"></i>Retry all failed ({{ number_format($logStats['failed']) }})
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif

                <form class="adm-toolbar" method="GET" action="{{ route('notifications.index') }}" role="search">
                    <input type="hidden" name="tab" value="logs">
                    <div class="adm-search">
                        <label class="visually-hidden" for="logSearch">Search delivery logs</label>
                        <i class="bx bx-search" aria-hidden="true"></i>
                        <input class="form-control" type="search" id="logSearch" name="search" value="{{ $logSearch }}" placeholder="Recipient, email, title or error">
                    </div>
                    <div class="adm-filter">
                        <label class="visually-hidden" for="logStatus">Status</label>
                        <select class="form-select" id="logStatus" name="status">
                            <option value="">All statuses</option>
                            @foreach (\App\Models\NotificationLog::STATUSES as $stKey => $stLabel)
                                <option value="{{ $stKey }}" @selected($logStatus === $stKey)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="adm-filter">
                        <label class="visually-hidden" for="logChannel">Channel</label>
                        <select class="form-select" id="logChannel" name="channel">
                            <option value="">All channels</option>
                            @foreach (\App\Models\NotificationLog::CHANNELS as $chKey => $chLabel)
                                <option value="{{ $chKey }}" @selected($logChannel === $chKey)>{{ $chLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="adm-filter">
                        <label class="visually-hidden" for="logCategory">Category</label>
                        <select class="form-select" id="logCategory" name="category">
                            <option value="">All categories</option>
                            @foreach (\App\Models\NotificationLog::CATEGORIES as $catKey => $catLabel)
                                <option value="{{ $catKey }}" @selected($logCategory === $catKey)>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-secondary" type="submit">Search</button>
                    @if ($logsFiltered)
                        <a class="btn btn-link adm-clear" href="{{ $tabUrl('logs') }}">Clear</a>
                    @endif
                </form>

                @if ($logs->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table adm-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Recipient</th>
                                    <th scope="col">Notification</th>
                                    <th scope="col" class="adm-hide-lg">Audience</th>
                                    <th scope="col">Channel</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="adm-hide-md">Attempts &amp; Time</th>
                                    <th scope="col" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    @php
                                        $recName = $log->recipient_name ?: ($log->recipient?->name ?: 'Recipient');
                                        $recInitial = mb_strtoupper(mb_substr(trim((string) $recName), 0, 1)) ?: '?';
                                        $tint = $avatarTints[crc32($recName) % count($avatarTints)];
                                        $when = $log->sent_at ?? $log->failed_at ?? $log->created_at;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="adm-avatar-initial" style="background-color: {{ $tint }}; color: #17171A;">{{ $recInitial }}</span>
                                                <div class="min-w-0">
                                                    <div class="fw-medium text-dark text-truncate" style="max-width: 170px;">{{ $recName }}</div>
                                                    <div class="text-muted text-truncate" style="max-width: 190px; font-size: 12px;">{{ $log->recipient_email ?: '—' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div class="d-flex flex-wrap align-items-center gap-1">
                                                    <span class="fw-medium text-dark">{{ \Illuminate\Support\Str::limit($log->title, 48) }}</span>
                                                    <span class="adm-cat-chip is-{{ $log->category }}">{{ $log->categoryLabel() }}</span>
                                                </div>
                                                <span class="text-muted text-wrap" style="max-width: 280px; font-size: 12px;">
                                                    {{ \Illuminate\Support\Str::limit($log->message, 80) }}
                                                </span>
                                                @if ($log->status === \App\Models\NotificationLog::STATUS_FAILED && $log->error_message)
                                                    <span class="text-danger text-wrap" style="max-width: 280px; font-size: 11.5px;">
                                                        <i class="bx bx-error-alt me-1" aria-hidden="true"></i>{{ \Illuminate\Support\Str::limit($log->error_message, 90) }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="adm-hide-lg text-nowrap text-muted" style="font-size: 12.5px;">
                                            {{ $log->targetSummary() }}
                                        </td>
                                        <td class="text-nowrap">
                                            @if ($log->channel === \App\Models\NotificationLog::CHANNEL_EMAIL)
                                                <span class="adm-channel-pill is-email">
                                                    <i class="bx bx-envelope" aria-hidden="true"></i>Email
                                                </span>
                                            @else
                                                <span class="adm-channel-pill is-push">
                                                    <i class="bx bx-bell" aria-hidden="true"></i>Push
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge {{ $log->statusBadgeClass() }}">
                                                {{ \App\Models\NotificationLog::STATUSES[$log->status] ?? ucfirst($log->status) }}
                                            </span>
                                        </td>
                                        <td class="adm-hide-md text-nowrap">
                                            <div class="text-dark" style="font-size: 13px;">{{ $log->attempts }} {{ Str::plural('try', $log->attempts) }}</div>
                                            <div class="text-muted" style="font-size: 12px;" title="{{ $when?->format('j M Y, g:i A') }}">
                                                {{ $when?->diffForHumans() ?? '—' }}
                                            </div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#logDetailModal-{{ $log->id }}" title="View details">
                                                    <i class="bx bx-show" aria-hidden="true"></i>
                                                </button>
                                                @if ($canResend)
                                                    <form action="{{ route('notifications.logs.resend', $log->id) }}" method="POST" class="d-inline m-0">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm {{ $log->status === \App\Models\NotificationLog::STATUS_FAILED ? 'btn-primary' : 'btn-secondary' }}" title="{{ $log->status === \App\Models\NotificationLog::STATUS_QUEUED ? 'Send now' : 'Resend' }}">
                                                            <i class="bx bx-refresh me-1" aria-hidden="true"></i>{{ $log->status === \App\Models\NotificationLog::STATUS_FAILED ? 'Retry' : ($log->status === \App\Models\NotificationLog::STATUS_QUEUED ? 'Send now' : 'Resend') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>

                                            {{-- Detail Modal --}}
                                            <div class="modal fade text-start" id="logDetailModal-{{ $log->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Delivery Log #{{ $log->id }}</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body d-flex flex-column gap-3">
                                                            <div class="d-flex flex-wrap gap-2">
                                                                <span class="badge {{ $log->statusBadgeClass() }}">{{ ucfirst($log->status) }}</span>
                                                                <span class="adm-channel-pill is-{{ $log->channel }}">{{ \App\Models\NotificationLog::CHANNELS[$log->channel] ?? ucfirst($log->channel) }}</span>
                                                                <span class="adm-cat-chip is-{{ $log->category }}">{{ $log->categoryLabel() }}</span>
                                                            </div>
                                                            <div>
                                                                <div class="text-muted" style="font-size: 12px;">Recipient</div>
                                                                <div class="fw-medium">{{ $recName }} ({{ $log->recipient_email ?: 'No email' }})</div>
                                                            </div>
                                                            <div>
                                                                <div class="text-muted" style="font-size: 12px;">Audience &amp; Sender</div>
                                                                <div>{{ $log->targetSummary() }} · Sent by {{ $log->sender?->name ?? 'System' }}</div>
                                                            </div>
                                                            <div>
                                                                <div class="text-muted" style="font-size: 12px;">Title</div>
                                                                <div class="fw-semibold">{{ $log->title }}</div>
                                                            </div>
                                                            <div>
                                                                <div class="text-muted" style="font-size: 12px;">Message</div>
                                                                <div class="p-3 rounded-3" style="background: #FAFAFA; border: 1px solid #EBEBED; white-space: pre-line; font-size: 13.5px;">{{ $log->message }}</div>
                                                            </div>
                                                            @if ($log->action_url)
                                                                <div>
                                                                    <div class="text-muted" style="font-size: 12px;">Action Button</div>
                                                                    <a href="{{ $log->action_url }}" target="_blank" rel="noopener">{{ $log->action_text ?: $log->action_url }}</a>
                                                                </div>
                                                            @endif
                                                            @if ($log->error_message)
                                                                <div>
                                                                    <div class="text-danger fw-medium" style="font-size: 12px;">Failure Error</div>
                                                                    <div class="p-3 rounded-3 text-danger" style="background: #FEF2F2; border: 1px solid #FECACA; font-size: 12.5px; word-break: break-word;">{{ $log->error_message }}</div>
                                                                </div>
                                                            @endif
                                                            <div class="text-muted" style="font-size: 12px;">
                                                                Created: {{ $log->created_at->format('j M Y, g:i A') }}
                                                                @if ($log->sent_at)
                                                                    · Sent: {{ $log->sent_at->format('j M Y, g:i A') }}
                                                                @endif
                                                                @if ($log->failed_at)
                                                                    · Failed: {{ $log->failed_at->format('j M Y, g:i A') }}
                                                                @endif
                                                                · Attempts: {{ $log->attempts }}
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            @if ($canResend)
                                                                <form action="{{ route('notifications.logs.resend', $log->id) }}" method="POST" class="m-0">
                                                                    @csrf
                                                                    <button type="submit" class="btn btn-primary">
                                                                        <i class="bx bx-refresh me-1" aria-hidden="true"></i>Resend Now
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($logs->hasPages())
                        <div class="adm-pager">
                            {{ $logs->links() }}
                        </div>
                    @endif
                @else
                    <div class="adm-empty">
                        <span class="adm-empty-icon"><i class="bx bx-mail-send" aria-hidden="true"></i></span>
                        <p class="mb-1 fw-medium text-dark">
                            {{ $logsFiltered ? 'No delivery logs match these filters.' : 'No notifications dispatched yet.' }}
                        </p>
                        <p class="text-muted mb-3" style="font-size: 13px;">
                            {{ $logsFiltered ? 'Try adjusting or clearing your filter criteria.' : 'Every email and system push notification sent via the service is tracked here.' }}
                        </p>
                        @if ($canSendManual && ! $logsFiltered)
                            <a href="{{ $tabUrl('compose') }}" class="btn btn-primary">
                                <i class="bx bx-send me-1" aria-hidden="true"></i>Send your first notification
                            </a>
                        @endif
                    </div>
                @endif
            </section>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const userSelect = document.getElementById('selectNotificationUsers');
                if (userSelect && window.jQuery && jQuery.fn.select2) {
                    jQuery(userSelect).select2({
                        width: '100%',
                        placeholder: userSelect.dataset.placeholder || 'Select recipients...'
                    });
                }

                // Audience switcher (By Role / Specific Users / All Users)
                const targetRadios = document.querySelectorAll('input[name="target_type"]');
                const blocks = {
                    role: document.getElementById('targetRolesBlock'),
                    user: document.getElementById('targetUsersBlock'),
                    all: document.getElementById('targetAllBlock'),
                };

                function syncTargetBlocks() {
                    const checked = document.querySelector('input[name="target_type"]:checked');
                    const value = checked ? checked.value : 'role';
                    Object.keys(blocks).forEach(function (key) {
                        if (blocks[key]) {
                            blocks[key].style.display = key === value ? 'block' : 'none';
                        }
                    });
                }

                targetRadios.forEach(function (radio) {
                    radio.addEventListener('change', syncTargetBlocks);
                });
                syncTargetBlocks();

                // Live Preview sync
                const titleInput = document.getElementById('notifTitle');
                const messageInput = document.getElementById('notifMessage');
                const categorySelect = document.getElementById('notifCategory');
                const actionTextInput = document.getElementById('notifActionText');
                const actionUrlInput = document.getElementById('notifActionUrl');
                const channelRadios = document.querySelectorAll('input[name="channel"]');

                const previewTitle = document.getElementById('previewTitle');
                const previewMessage = document.getElementById('previewMessage');
                const previewCategory = document.getElementById('previewCategory');
                const previewChannelLabel = document.getElementById('previewChannelLabel');
                const previewCtaWrap = document.getElementById('previewCtaWrap');
                const previewCtaText = document.getElementById('previewCtaText');

                const channelLabels = {
                    email: 'Email only',
                    push: 'System push',
                    both: 'Email & Push'
                };

                function updatePreview() {
                    if (previewTitle && titleInput) {
                        previewTitle.textContent = titleInput.value.trim() || 'Your notification title';
                    }
                    if (previewMessage && messageInput) {
                        previewMessage.textContent = messageInput.value.trim() || 'Write your message on the left to preview how recipients will see it.';
                    }
                    if (previewCategory && categorySelect) {
                        const opt = categorySelect.options[categorySelect.selectedIndex];
                        previewCategory.textContent = opt ? opt.text : 'General';
                        previewCategory.className = 'adm-cat-chip is-' + categorySelect.value;
                    }
                    if (previewChannelLabel) {
                        const checkedCh = document.querySelector('input[name="channel"]:checked');
                        previewChannelLabel.textContent = checkedCh ? (channelLabels[checkedCh.value] || checkedCh.value) : 'Email & Push';
                    }
                    if (previewCtaWrap && previewCtaText && actionUrlInput) {
                        const hasUrl = actionUrlInput.value.trim() !== '';
                        previewCtaWrap.classList.toggle('d-none', !hasUrl);
                        if (hasUrl) {
                            previewCtaText.textContent = (actionTextInput && actionTextInput.value.trim()) || 'Learn more';
                        }
                    }
                }

                [titleInput, messageInput, categorySelect, actionTextInput, actionUrlInput].forEach(function (el) {
                    if (el) {
                        el.addEventListener('input', updatePreview);
                        el.addEventListener('change', updatePreview);
                    }
                });
                channelRadios.forEach(function (radio) {
                    radio.addEventListener('change', updatePreview);
                });
                updatePreview();
            });
        </script>
    @endpush
</x-app-layout>
