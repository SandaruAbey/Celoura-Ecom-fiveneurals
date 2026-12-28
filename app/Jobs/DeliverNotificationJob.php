<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

class DeliverNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60];

    public function __construct(
        public int $notificationLogId
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        $log = NotificationLog::find($this->notificationLogId);

        if (! $log || $log->status === NotificationLog::STATUS_SENT) {
            return;
        }

        $notificationService->deliverLog($log, throwOnFailure: true);
    }

    public function failed(Throwable $exception): void
    {
        $log = NotificationLog::find($this->notificationLogId);

        if (! $log || $log->status === NotificationLog::STATUS_SENT) {
            return;
        }

        $log->forceFill([
            'status' => NotificationLog::STATUS_FAILED,
            'failed_at' => now(),
            'error_message' => Str::limit($exception->getMessage(), 1000),
        ])->save();
    }
}
