<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificationHistoryRequest;
use App\Http\Requests\StoreNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function store(StoreNotificationRequest $request, NotificationService $notifications): JsonResponse
    {
        /** @var array{user_id: int|string, message: string, channel: string} $data */
        $data = $request->validated();

        $notification = $notifications->create(
            (int) $data['user_id'],
            $data['message'],
            $data['channel'],
        );

        return (new NotificationResource($notification))
            ->response()
            ->setStatusCode(201);
    }

    public function status(Notification $notification): JsonResponse
    {
        return response()->json([
            'data' => [
                'id' => $notification->id,
                'status' => $notification->status->value,
                'channel' => $notification->channel,
                'error_message' => $notification->error_message,
            ],
        ]);
    }

    public function history(NotificationHistoryRequest $request, User $user, NotificationService $notifications): AnonymousResourceCollection
    {
        /** @var array{status?: string|null, channel?: string|null, per_page?: int|string|null} $data */
        $data = $request->validated();

        $perPage = (int) ($data['per_page'] ?? 15);
        $paginator = $notifications->history(
            $user,
            $data['status'] ?? null,
            $data['channel'] ?? null,
            $perPage,
        );

        return NotificationResource::collection($paginator);
    }
}
