<?php

namespace App\Http\Controllers;

use App\Enums\NotificationReportStatus;
use App\Http\Requests\GenerateNotificationReportRequest;
use App\Http\Resources\NotificationReportResource;
use App\Models\NotificationReport;
use App\Models\User;
use App\Services\Reports\NotificationReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationReportController extends Controller
{
    public function store(
        GenerateNotificationReportRequest $request,
        User $user,
        NotificationReportService $reports,
    ): JsonResponse {
        /** @var array{date_from: string, date_to: string} $data */
        $data = $request->validated();

        $report = $reports->create(
            $user,
            Carbon::parse($data['date_from'])->startOfDay(),
            Carbon::parse($data['date_to'])->endOfDay(),
        );

        return (new NotificationReportResource($report))
            ->response()
            ->setStatusCode(202);
    }

    public function show(NotificationReport $report): NotificationReportResource
    {
        return new NotificationReportResource($report);
    }

    public function download(NotificationReport $report): JsonResponse|StreamedResponse
    {
        if ($report->status !== NotificationReportStatus::Ready || $report->file_path === null) {
            return response()->json([
                'message' => 'Report is not ready.',
                'status' => $report->status->value,
            ], 409);
        }

        $disk = Storage::disk($this->diskName());

        if (! $disk->exists($report->file_path)) {
            return response()->json([
                'message' => 'Report file was not found.',
            ], 404);
        }

        return $disk->download($report->file_path, "notification-report-{$report->id}.json");
    }

    private function diskName(): string
    {
        $disk = config('notifications.reports_disk', 'local');

        return is_string($disk) ? $disk : 'local';
    }
}
