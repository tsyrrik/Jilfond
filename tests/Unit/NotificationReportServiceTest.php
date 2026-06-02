<?php

namespace Tests\Unit;

use App\Enums\NotificationReportStatus;
use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationReport;
use App\Models\User;
use App\Services\Reports\NotificationReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_generation_counts_notifications_and_errors_by_channel(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $periodStart = Carbon::parse('2026-05-01 00:00:00');
        $periodEnd = Carbon::parse('2026-05-31 23:59:59');

        Notification::factory()->for($user)->create([
            'channel' => 'email',
            'status' => NotificationStatus::Sent,
            'created_at' => Carbon::parse('2026-05-10 10:00:00'),
        ]);
        Notification::factory()->for($user)->create([
            'channel' => 'email',
            'status' => NotificationStatus::Error,
            'created_at' => Carbon::parse('2026-05-11 10:00:00'),
        ]);
        Notification::factory()->for($user)->create([
            'channel' => 'telegram',
            'status' => NotificationStatus::Error,
            'created_at' => Carbon::parse('2026-05-12 10:00:00'),
        ]);
        Notification::factory()->for($user)->create([
            'channel' => 'telegram',
            'status' => NotificationStatus::Sent,
            'created_at' => Carbon::parse('2026-06-01 10:00:00'),
        ]);

        $report = NotificationReport::factory()->for($user)->create([
            'date_from' => $periodStart,
            'date_to' => $periodEnd,
        ]);

        app(NotificationReportService::class)->generate($report);

        $report->refresh();

        $this->assertSame(NotificationReportStatus::Ready, $report->status);
        $this->assertNotNull($report->file_path);
        Storage::disk('local')->assertExists($report->file_path);

        $contents = Storage::disk('local')->get($report->file_path);
        $payload = json_decode((string) $contents, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([
            [
                'channel' => 'email',
                'notifications' => 2,
                'errors' => 1,
            ],
            [
                'channel' => 'telegram',
                'notifications' => 1,
                'errors' => 1,
            ],
        ], $payload['channels']);
    }
}
