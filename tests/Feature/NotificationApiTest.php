<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_can_be_created_and_queued_for_delivery(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'message' => 'Apartment viewing reminder',
            'channel' => 'email',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.message', 'Apartment viewing reminder')
            ->assertJsonPath('data.channel', 'email')
            ->assertJsonPath('data.status', NotificationStatus::Processing->value);

        $notificationId = (int) $response->json('data.id');

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'user_id' => $user->id,
            'status' => NotificationStatus::Processing->value,
            'channel' => 'email',
        ]);

        Queue::assertPushed(
            SendNotificationJob::class,
            static fn (SendNotificationJob $job): bool => $job->notificationId === $notificationId,
        );
    }

    public function test_notification_payload_is_validated(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'message' => str_repeat('x', 501),
            'channel' => 'sms',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message', 'channel']);
    }

    public function test_notification_status_can_be_received(): void
    {
        $notification = Notification::factory()->create([
            'channel' => 'telegram',
            'status' => NotificationStatus::Sent,
        ]);

        $this->getJson("/api/notifications/{$notification->id}/status")
            ->assertOk()
            ->assertJsonPath('data.id', $notification->id)
            ->assertJsonPath('data.status', NotificationStatus::Sent->value)
            ->assertJsonPath('data.channel', 'telegram');
    }

    public function test_user_notification_history_can_be_filtered_by_status_and_channel(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Notification::factory()->for($user)->create([
            'channel' => 'email',
            'status' => NotificationStatus::Sent,
        ]);

        $matchingNotification = Notification::factory()->for($user)->create([
            'channel' => 'telegram',
            'status' => NotificationStatus::Error,
            'error_message' => 'Telegram API unavailable',
        ]);

        Notification::factory()->for($anotherUser)->create([
            'channel' => 'telegram',
            'status' => NotificationStatus::Error,
        ]);

        $this->getJson("/api/users/{$user->id}/notifications?status=error&channel=telegram")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingNotification->id)
            ->assertJsonPath('data.0.status', NotificationStatus::Error->value)
            ->assertJsonPath('data.0.channel', 'telegram');
    }
}
