<?php

namespace Tests\Feature;

use App\Enums\NotificationReportStatus;
use App\Jobs\GenerateNotificationReportJob;
use App\Models\NotificationReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_report_generation_can_be_requested(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->postJson("/api/users/{$user->id}/notification-reports", [
            'date_from' => '2026-05-01',
            'date_to' => '2026-05-31',
        ]);

        $response
            ->assertAccepted()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.status', NotificationReportStatus::Processing->value);

        $reportId = (int) $response->json('data.id');

        $this->assertDatabaseHas('notification_reports', [
            'id' => $reportId,
            'user_id' => $user->id,
            'status' => NotificationReportStatus::Processing->value,
        ]);

        Queue::assertPushed(
            GenerateNotificationReportJob::class,
            static fn (GenerateNotificationReportJob $job): bool => $job->reportId === $reportId,
        );
    }

    public function test_report_download_returns_conflict_until_report_is_ready(): void
    {
        $report = NotificationReport::factory()->create([
            'status' => NotificationReportStatus::Processing,
            'file_path' => null,
        ]);

        $this->getJson("/api/notification-reports/{$report->id}/download")
            ->assertConflict()
            ->assertJsonPath('status', NotificationReportStatus::Processing->value);
    }

    public function test_ready_report_can_be_downloaded(): void
    {
        Storage::fake('local');

        $report = NotificationReport::factory()->create([
            'status' => NotificationReportStatus::Ready,
            'file_path' => 'notification-reports/user-1/report-1.json',
        ]);

        Storage::disk('local')->put($report->file_path, '{"ok":true}');

        $response = $this->get("/api/notification-reports/{$report->id}/download");

        $response->assertOk();

        $contentDisposition = $response->headers->get('content-disposition', '');
        $this->assertStringContainsString("notification-report-{$report->id}.json", $contentDisposition);
    }
}
