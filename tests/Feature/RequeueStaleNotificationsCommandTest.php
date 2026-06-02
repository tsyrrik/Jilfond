<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RequeueStaleNotificationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_processing_notifications_are_requeued(): void
    {
        Queue::fake();
        Carbon::setTestNow('2026-06-01 12:00:00');
        $this->beforeApplicationDestroyed(static fn () => Carbon::setTestNow());

        $staleNotification = Notification::factory()->create([
            'status' => NotificationStatus::Processing,
            'updated_at' => now()->subMinutes(15),
        ]);

        $freshNotification = Notification::factory()->create([
            'status' => NotificationStatus::Processing,
            'updated_at' => now()->subMinutes(5),
        ]);

        $sentNotification = Notification::factory()->create([
            'status' => NotificationStatus::Sent,
            'updated_at' => now()->subMinutes(20),
        ]);

        $this->artisan('notifications:requeue-stale', [
            '--older-than' => 10,
            '--limit' => 100,
        ])
            ->expectsOutput('Requeued 1 stale notification(s).')
            ->assertSuccessful();

        Queue::assertPushed(
            SendNotificationJob::class,
            static fn (SendNotificationJob $job): bool => $job->notificationId === $staleNotification->id,
        );
        Queue::assertNotPushed(
            SendNotificationJob::class,
            static fn (SendNotificationJob $job): bool => $job->notificationId === $freshNotification->id
                || $job->notificationId === $sentNotification->id,
        );

        $this->assertTrue($staleNotification->fresh()?->updated_at?->equalTo(now()));
    }
}
