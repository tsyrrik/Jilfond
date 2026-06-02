<?php

namespace App\Services\Reports;

use App\Enums\NotificationReportStatus;
use App\Enums\NotificationStatus;
use App\Jobs\GenerateNotificationReportJob;
use App\Models\Notification;
use App\Models\NotificationReport;
use App\Models\User;
use App\Services\Notifications\NotificationChannelManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use JsonException;
use Throwable;

final readonly class NotificationReportService
{
    public function __construct(
        private NotificationChannelManager $channels,
    ) {}

    public function create(User $user, Carbon $dateFrom, Carbon $dateTo): NotificationReport
    {
        return DB::transaction(function () use ($user, $dateFrom, $dateTo): NotificationReport {
            $report = NotificationReport::query()->create([
                'user_id' => $user->id,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'status' => NotificationReportStatus::Processing,
            ]);

            GenerateNotificationReportJob::dispatch($report->id)->afterCommit();

            return $report;
        });
    }

    /**
     * @throws JsonException
     */
    public function generate(NotificationReport $report): void
    {
        if ($report->status === NotificationReportStatus::Ready) {
            return;
        }

        $report->forceFill([
            'status' => NotificationReportStatus::Processing,
            'error_message' => null,
        ])->save();

        $payload = $this->buildPayload($report);
        $path = $this->reportPath($report);
        $tmpPath = $path.'.tmp';
        $disk = Storage::disk($this->diskName());

        $disk->put($tmpPath, json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $disk->move($tmpPath, $path);

        $report->forceFill([
            'status' => NotificationReportStatus::Ready,
            'file_path' => $path,
            'error_message' => null,
        ])->save();
    }

    public function markAsError(NotificationReport $report, Throwable|string|null $reason = null): void
    {
        Storage::disk($this->diskName())->delete($this->reportPath($report).'.tmp');

        $report->forceFill([
            'status' => NotificationReportStatus::Error,
            'error_message' => $this->normalizeError($reason),
        ])->save();
    }

    /**
     * @return array{
     *     user_id: int,
     *     period: array{from: string, to: string},
     *     channels: list<array{channel: string, notifications: int, errors: int}>,
     *     generated_at: string
     * }
     */
    private function buildPayload(NotificationReport $report): array
    {
        $channels = [];

        foreach ($this->channels->supportedChannels() as $channel) {
            $channels[$channel] = [
                'channel' => $channel,
                'notifications' => 0,
                'errors' => 0,
            ];
        }

        $rows = Notification::query()
            ->select('channel')
            ->selectRaw('COUNT(*) as notifications_count')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as errors_count', [NotificationStatus::Error->value])
            ->where('user_id', $report->user_id)
            ->whereBetween('created_at', [$report->date_from, $report->date_to])
            ->groupBy('channel')
            ->orderBy('channel')
            ->get();

        foreach ($rows as $row) {
            $channel = (string) $row->getAttribute('channel');
            $channels[$channel] = [
                'channel' => $channel,
                'notifications' => (int) $row->getAttribute('notifications_count'),
                'errors' => (int) $row->getAttribute('errors_count'),
            ];
        }

        return [
            'user_id' => $report->user_id,
            'period' => [
                'from' => $report->date_from->toISOString(),
                'to' => $report->date_to->toISOString(),
            ],
            'channels' => array_values($channels),
            'generated_at' => now()->toISOString(),
        ];
    }

    private function reportPath(NotificationReport $report): string
    {
        return "notification-reports/user-{$report->user_id}/report-{$report->id}.json";
    }

    private function diskName(): string
    {
        $disk = config('notifications.reports_disk', 'local');

        return is_string($disk) ? $disk : 'local';
    }

    private function normalizeError(Throwable|string|null $reason): ?string
    {
        if ($reason instanceof Throwable) {
            return $reason->getMessage();
        }

        return $reason;
    }
}
