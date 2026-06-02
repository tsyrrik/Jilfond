<?php

namespace App\Services\Notifications\Channels;

use App\Contracts\NotificationChannelDriver;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

final class TelegramNotificationChannel implements NotificationChannelDriver
{
    public function send(Notification $notification): void
    {
        Log::info('Telegram notification delivery stub executed.', [
            'notification_id' => $notification->id,
            'user_id' => $notification->user_id,
        ]);
    }
}
