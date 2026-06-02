<?php

namespace Tests\Unit;

use App\Contracts\NotificationChannelDriver;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Services\Notifications\NotificationChannelManager;
use App\Services\Notifications\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SendNotificationJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_delivery_marks_notification_as_sent(): void
    {
        $notification = Notification::factory()->create([
            'status' => NotificationStatus::Processing,
            'channel' => 'email',
        ]);

        $channels = new NotificationChannelManager($this->app, [
            'email' => SuccessfulNotificationChannelDriver::class,
        ]);

        $job = new SendNotificationJob($notification->id);
        $job->handle($channels, app(NotificationService::class));

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Sent->value,
            'error_message' => null,
        ]);

        $this->assertNotNull($notification->fresh()?->sent_at);
    }

    public function test_failed_delivery_marks_notification_as_error(): void
    {
        $notification = Notification::factory()->create([
            'status' => NotificationStatus::Processing,
            'channel' => 'telegram',
        ]);

        $job = new SendNotificationJob($notification->id);
        $job->failed(new RuntimeException('Telegram timeout'));

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Error->value,
            'error_message' => 'Telegram timeout',
        ]);
    }

    public function test_driver_exception_keeps_notification_processing_until_job_is_marked_failed(): void
    {
        $notification = Notification::factory()->create([
            'status' => NotificationStatus::Processing,
            'channel' => 'telegram',
        ]);

        $channels = new NotificationChannelManager($this->app, [
            'telegram' => FailingNotificationChannelDriver::class,
        ]);

        $job = new SendNotificationJob($notification->id);

        try {
            $job->handle($channels, app(NotificationService::class));
            $this->fail('Expected delivery exception was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Telegram timeout', $exception->getMessage());
        }

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Processing->value,
            'error_message' => null,
            'sent_at' => null,
        ]);

        $job->failed(new RuntimeException('Telegram timeout'));

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Error->value,
            'error_message' => 'Telegram timeout',
        ]);
    }
}

final class SuccessfulNotificationChannelDriver implements NotificationChannelDriver
{
    public function send(Notification $notification): void
    {
        //
    }
}

final class FailingNotificationChannelDriver implements NotificationChannelDriver
{
    public function send(Notification $notification): void
    {
        throw new RuntimeException('Telegram timeout');
    }
}
