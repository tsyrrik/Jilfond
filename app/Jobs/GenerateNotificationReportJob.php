<?php

namespace App\Jobs;

use App\Enums\NotificationReportStatus;
use App\Models\NotificationReport;
use App\Services\Reports\NotificationReportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class GenerateNotificationReportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $reportId,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(NotificationReportService $reports): void
    {
        $report = NotificationReport::query()->findOrFail($this->reportId);

        if ($report->status === NotificationReportStatus::Ready) {
            return;
        }

        $reports->generate($report);
    }

    public function failed(?Throwable $exception): void
    {
        $report = NotificationReport::query()->find($this->reportId);

        if ($report === null || $report->status === NotificationReportStatus::Ready) {
            return;
        }

        app(NotificationReportService::class)->markAsError($report, $exception);
    }
}
