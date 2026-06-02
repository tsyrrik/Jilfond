<?php

namespace App\Http\Requests;

use App\Enums\NotificationStatus;
use App\Services\Notifications\NotificationChannelManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationHistoryRequest extends FormRequest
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
            'status' => ['nullable', 'string', Rule::in(NotificationStatus::values())],
            'channel' => ['nullable', 'string', Rule::in(app(NotificationChannelManager::class)->supportedChannels())],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
