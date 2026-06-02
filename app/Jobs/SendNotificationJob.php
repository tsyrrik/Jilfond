<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Services\Notifications\NotificationChannelManager;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $notificationId,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [5, 30, 120];
    }

    public function handle(NotificationChannelManager $channels, NotificationService $notifications): void
    {
        $notification = Notification::query()->findOrFail($this->notificationId);

        if ($notification->status === NotificationStatus::Sent) {
            return;
        }

        $channels->send($notification);
        $notifications->markAsSent($notification);
    }

    public function failed(?Throwable $exception): void
    {
        $notification = Notification::query()->find($this->notificationId);

        if ($notification === null || $notification->status === NotificationStatus::Sent) {
            return;
        }

        app(NotificationService::class)->markAsError($notification, $exception);
    }
}
