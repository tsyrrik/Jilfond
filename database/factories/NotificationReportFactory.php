<?php

namespace Database\Factories;

use App\Enums\NotificationReportStatus;
use App\Models\NotificationReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationReport>
 */
class NotificationReportFactory extends Factory
{
    protected $model = NotificationReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dateFrom = now()->subWeek();

        return [
            'user_id' => User::factory(),
            'date_from' => $dateFrom,
            'date_to' => $dateFrom->copy()->addWeek(),
            'status' => NotificationReportStatus::Processing,
            'file_path' => null,
            'error_message' => null,
        ];
    }
}
