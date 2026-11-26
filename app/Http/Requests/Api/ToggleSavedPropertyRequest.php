<?php

namespace App\Http\Requests\Api;

class ToggleSavedPropertyRequest extends BaseJsonApiRequest
{
    public function rules(): array
    {
        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'property_id.exists' => 'The selected property does not exist.',
        ];
    }
}
