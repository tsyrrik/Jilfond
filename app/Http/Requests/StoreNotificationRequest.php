<?php

namespace App\Http\Requests;

use App\Services\Notifications\NotificationChannelManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'message' => ['required', 'string', 'max:500'],
            'channel' => ['required', 'string', Rule::in(app(NotificationChannelManager::class)->supportedChannels())],
        ];
    }
}
