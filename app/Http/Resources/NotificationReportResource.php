<?php

namespace App\Http\Resources;

use App\Enums\NotificationReportStatus;
use App\Models\NotificationReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NotificationReport
 */
class NotificationReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'date_from' => $this->date_from->toISOString(),
            'date_to' => $this->date_to->toISOString(),
            'status' => $this->status->value,
            'file_path' => $this->file_path,
            'error_message' => $this->error_message,
            'download_url' => $this->status === NotificationReportStatus::Ready
                ? route('notification-reports.download', ['report' => $this->id])
                : null,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
