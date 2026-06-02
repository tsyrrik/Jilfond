<?php

namespace App\Services\Notifications;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

final class NotificationService
{
    public function create(int $userId, string $message, string $channel): Notification
    {
        return DB::transaction(function () use ($userId, $message, $channel): Notification {
            $notification = Notification::query()->create([
                'user_id' => $userId,
                'message' => $message,
                'channel' => $channel,
                'status' => NotificationStatus::Processing,
            ]);

            SendNotificationJob::dispatch($notification->id)->afterCommit();

            return $notification;
        });
    }

    public function markAsSent(Notification $notification): void
    {
        $notification->forceFill([
            'status' => NotificationStatus::Sent,
            'error_message' => null,
            'sent_at' => now(),
        ])->save();
    }

    public function markAsError(Notification $notification, Throwable|string|null $reason = null): void
    {
        $notification->forceFill([
            'status' => NotificationStatus::Error,
            'error_message' => $this->normalizeError($reason),
        ])->save();
    }

    public function requeueStaleProcessing(int $olderThanMinutes, int $limit): int
    {
        $notifications = Notification::query()
            ->where('status', NotificationStatus::Processing)
            ->where('updated_at', '<=', now()->subMinutes($olderThanMinutes))
            ->oldest('id')
            ->limit($limit)
            ->get();

        foreach ($notifications as $notification) {
            SendNotificationJob::dispatch($notification->id);
            $notification->touch();
        }

        return $notifications->count();
    }

    /**
     * @return LengthAwarePaginator<int, Notification>
     */
    public function history(User $user, ?string $status, ?string $channel, int $perPage): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator<int, Notification> $paginator */
        $paginator = Notification::query()
            ->where('user_id', $user->id)
            ->when($status !== null, static function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($channel !== null, static function (Builder $query) use ($channel): void {
                $query->where('channel', $channel);
            })
            ->latest('id')
            ->paginate($perPage);

        return $paginator;
    }

    private function normalizeError(Throwable|string|null $reason): ?string
    {
        if ($reason instanceof Throwable) {
            return $reason->getMessage();
        }

        return $reason;
    }
}
