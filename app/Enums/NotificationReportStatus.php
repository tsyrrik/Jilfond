<?php

namespace App\Enums;

enum NotificationReportStatus: string
{
    case Processing = 'processing';
    case Ready = 'ready';
    case Error = 'error';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
