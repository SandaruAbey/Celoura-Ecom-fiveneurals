<?php

namespace App\Services;

use App\Jobs\DeliverNotificationJob;
use App\Mail\CustomNotificationMail;
use App\Models\NotificationLog;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Centralized notification dispatcher for Email & System Push notifications.
 *
 * Easily callable from anywhere via dependency injection or the `notifier()` helper:
 *   notifier()->sendToUsers($users, 'Title', 'Message', 'both', ['category' => 'promotion']);
 *   notifier()->sendToRoles(['user', 'vendor'], 'Title', 'Message', ['email', 'push']);
 *   notifier()->sendToPermission('view_order_management', 'New Order', 'Order #12', 'push');
 *   notifier()->sendToAll('Announcement', 'Holiday hours...', 'email', ['queue' => true]);
 */
class NotificationService
{
    /**
     * Send notification to one or more specific users (User model, Collection, or array of IDs/Users).
     *
     * @param  User|Collection<int, User>|array<int, int|User>  $users
     * @param  string|array<int, string>  $channels  'email', 'push', 'both', or ['email', 'push']
     * @param  array<string, mixed>  $options
     * @return array{batch_id: string, recipients: int, total: int, sent: int, queued: int, failed: int, logs: Collection<int, NotificationLog>}
     */
    public function sendToUsers(
        User|Collection|array $users,
        string $title,
        string $message,
        string|array $channels = 'both',
        array $options = []
    ): array {
        $resolvedUsers = $this->resolveUsers($users);
        $targetValue = $options['target_value'] ?? $this->summarizeUserTarget($resolvedUsers);

        return $this->dispatchToCollection(
            users: $resolvedUsers,
            title: $title,
            message: $message,
            channels: $channels,
            targetType: $options['target_type'] ?? 'user',
            targetValue: $targetValue,
            options: $options
        );
    }

    /**
     * Send notification to all active users having any of the given Spatie role names.
     * Always resolves by role name — never hardcoded role IDs.
     *
     * @param  string|array<int, string>  $roles
     * @param  string|array<int, string>  $channels
     * @param  array<string, mixed>  $options
     * @return array{batch_id: string, recipients: int, total: int, sent: int, queued: int, failed: int, logs: Collection<int, NotificationLog>}
     */
    public function sendToRoles(
        string|array $roles,
        string $title,
        string $message,
        string|array $channels = 'both',
        array $options = []
    ): array {
        $roleNames = collect(is_array($roles) ? $roles : [$roles])
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($roleNames)) {
            return $this->emptyResult();
        }

        $query = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roleNames));

        if (empty($options['include_blocked'])) {
            $query->where(fn ($q) => $q->where('is_blocked', false)->orWhereNull('is_blocked'));
        }

        if (! empty($options['only_verified'])) {
            $query->whereNotNull('email_verified_at');
        }

        $users = $query->get()->unique('id')->values();

        return $this->dispatchToCollection(
            users: $users,
            title: $title,
            message: $message,
            channels: $channels,
            targetType: 'role',
            targetValue: implode(', ', $roleNames),
            options: $options
        );
    }

    /**
     * Send notification to all active users holding any of the given Spatie permission names.
     *
     * @param  string|array<int, string>  $permissions
     * @param  string|array<int, string>  $channels
     * @param  array<string, mixed>  $options
     * @return array{batch_id: string, recipients: int, total: int, sent: int, queued: int, failed: int, logs: Collection<int, NotificationLog>}
     */
    public function sendToPermission(
        string|array $permissions,
        string $title,
        string $message,
        string|array $channels = 'both',
        array $options = []
    ): array {
        $permissionNames = collect(is_array($permissions) ? $permissions : [$permissions])
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($permissionNames)) {
            return $this->emptyResult();
        }

        $query = User::permission($permissionNames);

        if (empty($options['include_blocked'])) {
            $query->where(fn ($q) => $q->where('is_blocked', false)->orWhereNull('is_blocked'));
        }

        $users = $query->get()->unique('id')->values();

        return $this->dispatchToCollection(
            users: $users,
            title: $title,
            message: $message,
            channels: $channels,
            targetType: 'permission',
            targetValue: implode(', ', $permissionNames),
            options: $options
        );
    }

    /**
     * Send notification to all active users in the system.
     *
     * @param  string|array<int, string>  $channels
     * @param  array<string, mixed>  $options
     * @return array{batch_id: string, recipients: int, total: int, sent: int, queued: int, failed: int, logs: Collection<int, NotificationLog>}
     */
    public function sendToAll(
        string $title,
        string $message,
        string|array $channels = 'both',
        array $options = []
    ): array {
        $query = User::query();

        if (empty($options['include_blocked'])) {
            $query->where(fn ($q) => $q->where('is_blocked', false)->orWhereNull('is_blocked'));
        }

        if (! empty($options['only_verified'])) {
            $query->whereNotNull('email_verified_at');
        }

        $users = $query->get();

        return $this->dispatchToCollection(
            users: $users,
            title: $title,
            message: $message,
            channels: $channels,
            targetType: 'all',
            targetValue: 'All active users',
            options: $options
        );
    }

    /**
     * Send a direct email to any email address (even without a User record) and log it.
     *
     * @param  array<string, mixed>  $options
     */
    public function sendToEmail(
        string $email,
        string $title,
        string $message,
        array $options = []
    ): NotificationLog {
        $sender = $options['sender'] ?? Auth::user();
        $queue = (bool) ($options['queue'] ?? false);

        $log = NotificationLog::create([
            'batch_id' => $options['batch_id'] ?? (string) Str::uuid(),
            'recipient_user_id' => $options['recipient_user_id'] ?? null,
            'recipient_email' => trim($email),
            'recipient_name' => $options['recipient_name'] ?? 'Valued Customer',
            'sender_user_id' => $sender instanceof User ? $sender->id : null,
            'target_type' => 'email',
            'target_value' => trim($email),
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'category' => $this->normalizeCategory($options['category'] ?? 'general'),
            'title' => $title,
            'message' => $message,
            'action_text' => $options['action_text'] ?? null,
            'action_url' => $options['action_url'] ?? null,
            'status' => NotificationLog::STATUS_QUEUED,
            'meta' => $options['meta'] ?? null,
        ]);

        if ($queue) {
            DeliverNotificationJob::dispatch($log->id);
        } else {
            $this->deliverLog($log);
        }

        return $log->fresh();
    }

    /**
     * Resend an existing NotificationLog (failed, queued, or previously sent).
     */
    public function resend(NotificationLog $log, bool $queue = false): NotificationLog
    {
        $log->forceFill([
            'status' => NotificationLog::STATUS_QUEUED,
            'error_message' => null,
            'failed_at' => null,
        ])->save();

        if ($queue) {
            DeliverNotificationJob::dispatch($log->id);
            return $log->fresh();
        }

        return $this->deliverLog($log);
    }

    /**
     * Retry all currently failed notification logs.
     *
     * @return array{total: int, sent: int, failed: int}
     */
    public function resendAllFailed(bool $queue = false, int $limit = 100): array
    {
        $logs = NotificationLog::where('status', NotificationLog::STATUS_FAILED)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($logs as $log) {
            $updated = $this->resend($log, $queue);
            if ($updated->status === NotificationLog::STATUS_SENT) {
                $sent++;
            } elseif ($updated->status === NotificationLog::STATUS_FAILED) {
                $failed++;
            }
        }

        return [
            'total' => $logs->count(),
            'sent' => $sent,
            'failed' => $failed,
        ];
    }

    /**
     * Process queued notification logs directly (useful when no queue worker daemon is running).
     *
     * @return array{total: int, sent: int, failed: int}
     */
    public function processQueued(int $limit = 50): array
    {
        $logs = NotificationLog::where('status', NotificationLog::STATUS_QUEUED)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($logs as $log) {
            $updated = $this->deliverLog($log);
            if ($updated->status === NotificationLog::STATUS_SENT) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'total' => $logs->count(),
            'sent' => $sent,
            'failed' => $failed,
        ];
    }

    /**
     * Execute actual delivery for a single NotificationLog row and persist its outcome.
     */
    public function deliverLog(NotificationLog $log, bool $throwOnFailure = false): NotificationLog
    {
        $log->attempts = ($log->attempts ?? 0) + 1;
        $log->save();

        try {
            if ($log->channel === NotificationLog::CHANNEL_PUSH) {
                $recipient = $log->recipient;
                if (! $recipient) {
                    throw new \RuntimeException('Recipient user account no longer exists.');
                }

                $sender = $log->sender;

                $recipient->notify(new SystemNotification([
                    'title' => $log->title,
                    'message' => $log->message,
                    'category' => $log->category,
                    'action_text' => $log->action_text,
                    'action_url' => $log->action_url,
                    'sender' => $sender ? ['id' => $sender->id, 'name' => $sender->name] : ['id' => null, 'name' => 'System'],
                ]));
            } elseif ($log->channel === NotificationLog::CHANNEL_EMAIL) {
                $email = trim((string) ($log->recipient_email ?: $log->recipient?->email));
                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \RuntimeException('Recipient does not have a valid email address.');
                }

                Mail::to($email)->send(new CustomNotificationMail(
                    title: $log->title,
                    messageBody: $log->message,
                    recipientName: $log->recipient_name ?: ($log->recipient?->name ?: 'Valued Customer'),
                    category: $log->category ?: 'general',
                    actionText: $log->action_text,
                    actionUrl: $log->action_url
                ));
            } else {
                throw new \InvalidArgumentException("Unsupported notification channel: {$log->channel}");
            }

            $log->forceFill([
                'status' => NotificationLog::STATUS_SENT,
                'sent_at' => now(),
                'failed_at' => null,
                'error_message' => null,
            ])->save();
        } catch (Throwable $e) {
            Log::error("NotificationLog #{$log->id} ({$log->channel}) delivery failed: {$e->getMessage()}");

            $log->forceFill([
                'status' => NotificationLog::STATUS_FAILED,
                'failed_at' => now(),
                'error_message' => Str::limit($e->getMessage(), 1000),
            ])->save();

            if ($throwOnFailure) {
                throw $e;
            }
        }

        return $log->fresh();
    }

    /**
     * Normalize channel argument ('email', 'push', 'both', or array) into canonical channel list.
     *
     * @param  string|array<int, string>  $channels
     * @return array<int, string>
     */
    public function normalizeChannels(string|array $channels): array
    {
        if (is_string($channels)) {
            $channels = strtolower(trim($channels));
            if ($channels === 'both' || $channels === 'all') {
                return [NotificationLog::CHANNEL_EMAIL, NotificationLog::CHANNEL_PUSH];
            }
            $channels = [$channels];
        }

        $valid = [NotificationLog::CHANNEL_EMAIL, NotificationLog::CHANNEL_PUSH];

        return collect($channels)
            ->map(fn ($ch) => strtolower(trim((string) $ch)))
            ->flatMap(fn ($ch) => $ch === 'both' ? $valid : [$ch])
            ->filter(fn ($ch) => in_array($ch, $valid, true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Core batch dispatcher used by all targeting methods.
     *
     * @param  Collection<int, User>  $users
     * @param  string|array<int, string>  $channels
     * @param  array<string, mixed>  $options
     * @return array{batch_id: string, recipients: int, total: int, sent: int, queued: int, failed: int, logs: Collection<int, NotificationLog>}
     */
    protected function dispatchToCollection(
        Collection $users,
        string $title,
        string $message,
        string|array $channels,
        string $targetType,
        ?string $targetValue,
        array $options = []
    ): array {
        $resolvedChannels = $this->normalizeChannels($channels);

        if ($users->isEmpty() || empty($resolvedChannels)) {
            return $this->emptyResult();
        }

        $batchId = (string) ($options['batch_id'] ?? Str::uuid());
        $sender = array_key_exists('sender', $options) ? $options['sender'] : Auth::user();
        $senderId = $sender instanceof User ? $sender->id : null;
        $category = $this->normalizeCategory($options['category'] ?? 'general');
        $actionText = isset($options['action_text']) && trim((string) $options['action_text']) !== ''
            ? trim((string) $options['action_text'])
            : null;
        $actionUrl = isset($options['action_url']) && trim((string) $options['action_url']) !== ''
            ? trim((string) $options['action_url'])
            : null;
        $queue = (bool) ($options['queue'] ?? false);
        $meta = $options['meta'] ?? null;

        $logs = collect();
        $sent = 0;
        $queued = 0;
        $failed = 0;

        foreach ($users as $user) {
            foreach ($resolvedChannels as $channel) {
                $log = NotificationLog::create([
                    'batch_id' => $batchId,
                    'recipient_user_id' => $user->id,
                    'recipient_email' => $user->email,
                    'recipient_name' => $user->name,
                    'sender_user_id' => $senderId,
                    'target_type' => $targetType,
                    'target_value' => $targetValue,
                    'channel' => $channel,
                    'category' => $category,
                    'title' => $title,
                    'message' => $message,
                    'action_text' => $actionText,
                    'action_url' => $actionUrl,
                    'status' => NotificationLog::STATUS_QUEUED,
                    'meta' => $meta,
                ]);

                if ($queue) {
                    DeliverNotificationJob::dispatch($log->id);
                    $queued++;
                } else {
                    $log = $this->deliverLog($log);
                    if ($log->status === NotificationLog::STATUS_SENT) {
                        $sent++;
                    } else {
                        $failed++;
                    }
                }

                $logs->push($log);
            }
        }

        return [
            'batch_id' => $batchId,
            'recipients' => $users->count(),
            'total' => $logs->count(),
            'sent' => $sent,
            'queued' => $queued,
            'failed' => $failed,
            'logs' => $logs,
        ];
    }

    /**
     * @param  User|Collection<int, User>|array<int, int|User>  $users
     * @return Collection<int, User>
     */
    protected function resolveUsers(User|Collection|array $users): Collection
    {
        if ($users instanceof User) {
            return collect([$users]);
        }

        $items = $users instanceof Collection ? $users : collect($users);

        $models = $items->filter(fn ($u) => $u instanceof User);
        $ids = $items->filter(fn ($u) => is_numeric($u))->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->isNotEmpty()) {
            $models = $models->merge(User::whereIn('id', $ids)->get());
        }

        return $models->unique('id')->values();
    }

    protected function normalizeCategory(string $category): string
    {
        $category = strtolower(trim($category));

        return array_key_exists($category, NotificationLog::CATEGORIES) ? $category : 'general';
    }

    /**
     * @param  Collection<int, User>  $users
     */
    protected function summarizeUserTarget(Collection $users): string
    {
        $count = $users->count();
        if ($count === 0) {
            return 'No users';
        }
        if ($count === 1) {
            return (string) $users->first()->name;
        }

        return "{$count} users";
    }

    /**
     * @return array{batch_id: string, recipients: int, total: int, sent: int, queued: int, failed: int, logs: Collection<int, NotificationLog>}
     */
    protected function emptyResult(): array
    {
        return [
            'batch_id' => (string) Str::uuid(),
            'recipients' => 0,
            'total' => 0,
            'sent' => 0,
            'queued' => 0,
            'failed' => 0,
            'logs' => collect(),
        ];
    }
}
