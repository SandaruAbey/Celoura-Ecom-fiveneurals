<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\CsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    public function menu(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = \App\View\Components\AppLayout::notificationMenu($request->user());

        return response()->json([
            'count' => $data['unreadCount'],
            'html' => view('layouts.partials.notification-menu', $data)->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $canViewInbox = $user->can('view_notification_management');
        $canSendManual = $user->can('manual_notification_management');
        $canViewLogs = $user->can('logs_notification_management');
        $canResend = $user->can('resend_notification_management');

        $requestedTab = (string) $request->query('tab', '');

        if ($requestedTab === 'compose') {
            abort_unless($canSendManual, 403, 'You do not have permission to send notifications.');
            $tab = 'compose';
        } elseif ($requestedTab === 'logs') {
            abort_unless($canViewLogs, 403, 'You do not have permission to view notification logs.');
            $tab = 'logs';
        } elseif ($requestedTab === 'inbox') {
            abort_unless($canViewInbox, 403, 'You do not have permission to view notifications.');
            $tab = 'inbox';
        } else {
            if ($canViewInbox) {
                $tab = 'inbox';
            } elseif ($canSendManual) {
                $tab = 'compose';
            } elseif ($canViewLogs) {
                $tab = 'logs';
            } else {
                $tab = 'inbox';
            }
        }

        // 1. Inbox data
        $unreadTotal = $user->unreadNotifications()->count();
        $inboxFilter = (string) $request->query('inbox_filter', 'all');
        $inboxSearch = trim((string) $request->query('inbox_search', ''));
        $notifications = collect();

        if ($canViewInbox) {
            $inboxQuery = $inboxFilter === 'unread'
                ? $user->unreadNotifications()
                : $user->notifications();

            if ($inboxSearch !== '') {
                $like = '%' . addcslashes($inboxSearch, '%_\\') . '%';
                $inboxQuery->where('data', 'like', $like);
            }

            $notifications = $inboxQuery
                ->latest('created_at')
                ->paginate(15, ['*'], 'inbox_page')
                ->withQueryString();
        }

        // 2. Compose data (role-wise by role name, user-wise by active users)
        $roles = collect();
        $users = collect();
        $totalActiveUsers = 0;

        if ($canSendManual) {
            $isSuper = systemControl()->isSuperAdmin($user);
            $roles = Role::query()
                ->when(! $isSuper, fn ($q) => $q->where('name', '!=', 'superadmin'))
                ->withCount(['users' => function ($query) {
                    $query->where(fn ($q) => $q->where('is_blocked', false)->orWhereNull('is_blocked'));
                }])
                ->orderBy('name')
                ->get();

            $users = User::query()
                ->when(! $isSuper, fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->where('name', 'superadmin')))
                ->where(fn ($q) => $q->where('is_blocked', false)->orWhereNull('is_blocked'))
                ->orderBy('name')
                ->get(['id', 'name', 'email']);

            $totalActiveUsers = $users->count();
        }

        // 3. Delivery Logs & Queue Grid data
        $logStatus = (string) $request->query('status', '');
        $logChannel = (string) $request->query('channel', '');
        $logCategory = (string) $request->query('category', '');
        $logSearch = trim((string) $request->query('search', ''));

        $logStats = [
            'total' => 0,
            'sent' => 0,
            'queued' => 0,
            'failed' => 0,
        ];
        $logs = collect();

        if ($canViewLogs) {
            $isSuper = systemControl()->isSuperAdmin($user);
            $visibleLogsBase = fn () => NotificationLog::query()->when(! $isSuper, function ($q) {
                $q->whereDoesntHave('sender.roles', fn ($r) => $r->where('name', 'superadmin'))
                    ->whereDoesntHave('recipient.roles', fn ($r) => $r->where('name', 'superadmin'));
            });

            $counts = $visibleLogsBase()
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            $logStats = [
                'sent' => (int) ($counts[NotificationLog::STATUS_SENT] ?? 0),
                'queued' => (int) ($counts[NotificationLog::STATUS_QUEUED] ?? 0),
                'failed' => (int) ($counts[NotificationLog::STATUS_FAILED] ?? 0),
                'total' => (int) $counts->sum(),
            ];

            $logsQuery = $visibleLogsBase()
                ->with(['recipient:id,name,email', 'sender:id,name'])
                ->latest('id');

            if (in_array($logStatus, array_keys(NotificationLog::STATUSES), true)) {
                $logsQuery->where('status', $logStatus);
            }

            if (in_array($logChannel, array_keys(NotificationLog::CHANNELS), true)) {
                $logsQuery->where('channel', $logChannel);
            }

            if (in_array($logCategory, array_keys(NotificationLog::CATEGORIES), true)) {
                $logsQuery->where('category', $logCategory);
            }

            if ($logSearch !== '') {
                $logsQuery->search($logSearch);
            }

            $logs = $logsQuery
                ->paginate(15, ['*'], 'logs_page')
                ->withQueryString();
        }

        return view('notifications.index', compact(
            'tab',
            'canViewInbox',
            'canSendManual',
            'canViewLogs',
            'canResend',
            'notifications',
            'unreadTotal',
            'inboxFilter',
            'inboxSearch',
            'roles',
            'users',
            'totalActiveUsers',
            'logs',
            'logStats',
            'logStatus',
            'logChannel',
            'logCategory',
            'logSearch'
        ));
    }

    public function markAllAsRead(): RedirectResponse
    {
        auth()->user()->unreadNotifications->markAsRead();

        return redirect()->back()->with('success', 'All notifications marked as read.');
    }

    public function markAsRead(string $id): RedirectResponse
    {
        $notification = DatabaseNotification::find($id);

        if ($notification && (int) $notification->notifiable_id === (int) auth()->id()) {
            $notification->markAsRead();
        }

        return redirect()->back()->with('success', 'Notification marked as read.');
    }

    public function sendNotification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'in:role,user,all'],
            'roles' => ['required_if:target_type,role', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'users' => ['required_if:target_type,user', 'array'],
            'users.*' => ['integer', 'exists:users,id'],
            'channel' => ['required', 'in:email,push,both'],
            'category' => ['nullable', 'in:' . implode(',', array_keys(NotificationLog::CATEGORIES))],
            'delivery_mode' => ['nullable', 'in:now,queue'],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'action_text' => ['nullable', 'string', 'max:100'],
            'action_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }
                    $url = trim((string) $value);
                    $isSafeRelative = str_starts_with($url, '/') && ! str_starts_with($url, '//');
                    $isSafeHttp = filter_var($url, FILTER_VALIDATE_URL) !== false
                        && preg_match('/^https?:\/\//i', $url) === 1;

                    if (! $isSafeRelative && ! $isSafeHttp) {
                        $fail('The action URL must be a valid http(s) URL or a relative path starting with /.');
                    }
                },
            ],
        ]);

        $actionUrl = isset($validated['action_url']) && trim((string) $validated['action_url']) !== ''
            ? (str_starts_with(trim($validated['action_url']), '/')
                ? url(trim($validated['action_url']))
                : trim($validated['action_url']))
            : null;

        $options = [
            'category' => $validated['category'] ?? 'general',
            'sender' => Auth::user(),
            'action_text' => $validated['action_text'] ?? null,
            'action_url' => $actionUrl,
            'queue' => ($validated['delivery_mode'] ?? 'now') === 'queue',
        ];

        $result = match ($validated['target_type']) {
            'role' => $this->notificationService->sendToRoles(
                roles: $validated['roles'],
                title: $validated['title'],
                message: $validated['message'],
                channels: $validated['channel'],
                options: $options
            ),
            'user' => $this->notificationService->sendToUsers(
                users: $validated['users'],
                title: $validated['title'],
                message: $validated['message'],
                channels: $validated['channel'],
                options: $options
            ),
            'all' => $this->notificationService->sendToAll(
                title: $validated['title'],
                message: $validated['message'],
                channels: $validated['channel'],
                options: $options
            ),
        };

        if ($result['recipients'] === 0) {
            return redirect()
                ->route('notifications.index', ['tab' => 'compose'])
                ->withInput()
                ->with('warning', 'No matching active recipients were found for your selection.');
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'created',
            'description' => "Notification \"{$validated['title']}\" dispatched via {$validated['channel']} to {$result['recipients']} recipient(s) (sent: {$result['sent']}, queued: {$result['queued']}, failed: {$result['failed']})",
            'model_type' => NotificationLog::class,
            'model_id' => 0,
        ]);

        $redirectTab = $request->user()->can('logs_notification_management') ? 'logs' : 'compose';

        if ($result['queued'] > 0) {
            return redirect()
                ->route('notifications.index', ['tab' => $redirectTab])
                ->with('success', "Queued {$result['queued']} delivery item(s) for {$result['recipients']} recipient(s).");
        }

        if ($result['failed'] > 0 && $result['sent'] === 0) {
            return redirect()
                ->route('notifications.index', ['tab' => $redirectTab])
                ->with('danger', "All {$result['failed']} delivery attempt(s) failed. Check the Delivery Logs tab to inspect errors and retry.");
        }

        if ($result['failed'] > 0) {
            return redirect()
                ->route('notifications.index', ['tab' => $redirectTab])
                ->with('warning', "Sent {$result['sent']} notification(s), while {$result['failed']} failed. You can retry failed items from Delivery Logs.");
        }

        return redirect()
            ->route('notifications.index', ['tab' => $redirectTab])
            ->with('success', "Sent {$result['sent']} notification(s) to {$result['recipients']} recipient(s) successfully.");
    }

    public function resend(Request $request, NotificationLog $log): RedirectResponse
    {
        $queue = $request->boolean('queue');
        $updated = $this->notificationService->resend($log, $queue);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'description' => "Resent {$log->channel} notification #{$log->id} (\"{$log->title}\") — status: {$updated->status}",
            'model_type' => NotificationLog::class,
            'model_id' => $log->id,
        ]);

        if ($updated->status === NotificationLog::STATUS_SENT) {
            return redirect()->back()->with('success', "Notification #{$log->id} resent successfully.");
        }

        if ($updated->status === NotificationLog::STATUS_QUEUED) {
            return redirect()->back()->with('info', "Notification #{$log->id} has been re-queued.");
        }

        return redirect()->back()->with('danger', "Resend failed for #{$log->id}: " . ($updated->error_message ?: 'Unknown error'));
    }

    public function resendFailed(): RedirectResponse
    {
        $summary = $this->notificationService->resendAllFailed(queue: false);

        if ($summary['total'] === 0) {
            return redirect()->back()->with('info', 'There are no failed notifications to retry.');
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'description' => "Bulk retried {$summary['total']} failed notification(s) (sent: {$summary['sent']}, failed: {$summary['failed']})",
            'model_type' => NotificationLog::class,
            'model_id' => 0,
        ]);

        $flashType = $summary['failed'] === 0 ? 'success' : ($summary['sent'] > 0 ? 'warning' : 'danger');

        return redirect()->back()->with(
            $flashType,
            "Retried {$summary['total']} failed item(s): {$summary['sent']} sent, {$summary['failed']} still failing."
        );
    }

    public function processQueued(): RedirectResponse
    {
        $summary = $this->notificationService->processQueued();

        if ($summary['total'] === 0) {
            return redirect()->back()->with('info', 'There are no queued notifications waiting.');
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'description' => "Processed {$summary['total']} queued notification(s) (sent: {$summary['sent']}, failed: {$summary['failed']})",
            'model_type' => NotificationLog::class,
            'model_id' => 0,
        ]);

        $flashType = $summary['failed'] === 0 ? 'success' : ($summary['sent'] > 0 ? 'warning' : 'danger');

        return redirect()->back()->with(
            $flashType,
            "Processed {$summary['total']} queued item(s): {$summary['sent']} sent, {$summary['failed']} failed."
        );
    }

    public function export(Request $request)
    {
        $user = $request->user();
        $scope = (string) $request->query('scope', 'inbox');

        if ($scope === 'logs') {
            abort_unless($user->can('logs_notification_management'), 403);

            $status = (string) $request->query('status', '');
            $channel = (string) $request->query('channel', '');
            $category = (string) $request->query('category', '');
            $search = trim((string) $request->query('search', ''));

            $isSuper = systemControl()->isSuperAdmin($user);
            $query = NotificationLog::with(['recipient:id,name,email', 'sender:id,name'])
                ->when(! $isSuper, function ($q) {
                    $q->whereDoesntHave('sender.roles', fn ($r) => $r->where('name', 'superadmin'))
                        ->whereDoesntHave('recipient.roles', fn ($r) => $r->where('name', 'superadmin'));
                });
            if (in_array($status, [NotificationLog::STATUS_SENT, NotificationLog::STATUS_QUEUED, NotificationLog::STATUS_FAILED], true)) {
                $query->where('status', $status);
            }
            if (in_array($channel, [NotificationLog::CHANNEL_EMAIL, NotificationLog::CHANNEL_PUSH], true)) {
                $query->where('channel', $channel);
            }
            if ($category !== '') {
                $query->where('category', $category);
            }
            if ($search !== '') {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('title', 'like', $like)
                        ->orWhere('message', 'like', $like)
                        ->orWhere('recipient_email', 'like', $like)
                        ->orWhere('target_label', 'like', $like)
                        ->orWhereHas('recipient', fn ($r) => $r->where('name', 'like', $like)->orWhere('email', 'like', $like));
                });
            }

            $rows = $query->latest('id')->get()->map(fn (NotificationLog $log) => [
                $log->id,
                $log->created_at?->format('Y-m-d H:i') ?? '',
                $log->title,
                $log->category,
                strtoupper((string) $log->channel),
                strtoupper((string) $log->status),
                $log->recipient->name ?? ($log->target_label ?? 'Recipient'),
                $log->recipient_email ?? ($log->recipient->email ?? ''),
                $log->sender->name ?? 'System',
                (int) $log->attempts,
                $log->sent_at?->format('Y-m-d H:i') ?? '',
                $log->error_message ?? '',
            ]);

            return CsvExporter::download(
                'notification-logs-' . now()->format('Y-m-d') . '.csv',
                ['ID', 'Created', 'Title', 'Category', 'Channel', 'Status', 'Recipient', 'Email', 'Sender', 'Attempts', 'Sent At', 'Error'],
                $rows
            );
        }

        abort_unless($user->can('view_notification_management'), 403);

        $inboxFilter = (string) $request->query('inbox_filter', 'all');
        $inboxSearch = trim((string) $request->query('inbox_search', ''));
        $query = $inboxFilter === 'unread' ? $user->unreadNotifications() : $user->notifications();
        if ($inboxSearch !== '') {
            $like = '%' . addcslashes($inboxSearch, '%_\\') . '%';
            $query->where('data', 'like', $like);
        }

        $rows = $query->latest('created_at')->get()->map(fn ($n) => [
            $n->created_at?->format('Y-m-d H:i') ?? '',
            $n->data['title'] ?? 'Notification',
            $n->data['category'] ?? 'general',
            $n->data['sender']['name'] ?? 'System',
            $n->data['message'] ?? '',
            $n->read_at ? 'Read' : 'Unread',
        ]);

        return CsvExporter::download(
            'notifications-inbox-' . now()->format('Y-m-d') . '.csv',
            ['Date', 'Title', 'Category', 'Sender', 'Message', 'Status'],
            $rows
        );
    }
}
