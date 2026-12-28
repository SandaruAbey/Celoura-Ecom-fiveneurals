<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_PUSH = 'push';

    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    public const CHANNELS = [
        self::CHANNEL_EMAIL => 'Email',
        self::CHANNEL_PUSH => 'System Push',
    ];

    public const STATUSES = [
        self::STATUS_SENT => 'Sent',
        self::STATUS_QUEUED => 'Queued',
        self::STATUS_FAILED => 'Failed',
    ];

    public const CATEGORIES = [
        'general' => 'General',
        'promotion' => 'Promotion',
        'announcement' => 'Announcement',
        'order' => 'Order Update',
        'system' => 'System Alert',
    ];

    protected $fillable = [
        'batch_id',
        'recipient_user_id',
        'recipient_email',
        'recipient_name',
        'sender_user_id',
        'target_type',
        'target_value',
        'channel',
        'category',
        'title',
        'message',
        'action_text',
        'action_url',
        'status',
        'attempts',
        'error_message',
        'sent_at',
        'failed_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('title', 'like', $like)
                ->orWhere('message', 'like', $like)
                ->orWhere('recipient_name', 'like', $like)
                ->orWhere('recipient_email', 'like', $like)
                ->orWhere('target_value', 'like', $like)
                ->orWhere('error_message', 'like', $like);
        });
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'bg-success',
            self::STATUS_QUEUED => 'bg-warning',
            self::STATUS_FAILED => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function targetSummary(): string
    {
        return match ($this->target_type) {
            'role' => 'Role: ' . ($this->target_value ?: 'Any'),
            'permission' => 'Permission: ' . ($this->target_value ?: 'Any'),
            'all' => 'All Users',
            'email' => 'Direct Email',
            default => 'User',
        };
    }
}
