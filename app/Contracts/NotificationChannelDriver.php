<?php

namespace App\Contracts;

use App\Exceptions\NotificationDeliveryException;
use App\Models\Notification;

interface NotificationChannelDriver
{
    /**
     * @throws NotificationDeliveryException
     */
    public function send(Notification $notification): void;
}
