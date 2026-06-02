<?php

use App\Services\Notifications\Channels\EmailNotificationChannel;
use App\Services\Notifications\Channels\TelegramNotificationChannel;

return [
    'channels' => [
        'email' => EmailNotificationChannel::class,
        'telegram' => TelegramNotificationChannel::class,
    ],

    'reports_disk' => env('NOTIFICATION_REPORTS_DISK', 'local'),
];
