<?php

namespace App\Enums;

enum NotificationStatus: string
{
    case Processing = 'processing';
    case Sent = 'sent';
    case Error = 'error';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
