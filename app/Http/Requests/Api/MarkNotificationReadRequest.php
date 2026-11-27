<?php

namespace App\Http\Requests\Api;

class MarkNotificationReadRequest extends BaseJsonApiRequest
{
    public function rules(): array
    {
        return [
            'notification_id' => ['nullable', 'integer'],
            'notification_ids' => ['nullable', 'array'],
            'notification_ids.*' => ['integer'],
            'all' => ['nullable', 'boolean'],
        ];
    }
}
