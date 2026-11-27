<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class PropertyActionRequest extends BaseJsonApiRequest
{
    // protected function prepareForValidation(): void
    // {
    //     $payload = [];

    //     if (($action = $this->bodyInput('action')) !== null && is_string($action)) {
    //         $payload['action'] = strtolower(trim($action));
    //     }

    //     if ($this->route('property') && $this->bodyInput('property_id') === null) {
    //         $routeProperty = $this->route('property');
    //         $payload['property_id'] = is_object($routeProperty) ? $routeProperty->id : (int) $routeProperty;
    //     }

    //     if (!empty($payload)) {
    //         $this->merge($payload);
    //     }
    // }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'action' => ['required', 'string', Rule::in(['pause', 'unpause', 'resume', 'delete'])],
        ];
    }
}
