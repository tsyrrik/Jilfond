<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationChannelDriver;
use App\Models\Notification;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use RuntimeException;

final readonly class NotificationChannelManager
{
    /**
     * @param  array<string, class-string>  $drivers
     */
    public function __construct(
        private Container $container,
        private array $drivers,
    ) {}

    /**
     * @return list<string>
     */
    public function supportedChannels(): array
    {
        return array_keys($this->drivers);
    }

    public function send(Notification $notification): void
    {
        $driverClass = $this->drivers[$notification->channel] ?? null;

        if ($driverClass === null) {
            throw new InvalidArgumentException("Notification channel [{$notification->channel}] is not supported.");
        }

        $driver = $this->container->make($driverClass);

        if (! $driver instanceof NotificationChannelDriver) {
            throw new RuntimeException("Notification channel driver [{$driverClass}] must implement ".NotificationChannelDriver::class.'.');
        }

        $driver->send($notification);
    }
}
