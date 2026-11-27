<?php

namespace App\Http\Requests\Api;

use App\Models\PropertyRequest;
use Illuminate\Validation\Rule;

class SubmitPropertyRequestFormRequest extends BaseJsonApiRequest
{
    // protected function prepareForValidation(): void
    // {
    //     $payload = [];

    //     if (($type = $this->bodyInput('request_type')) !== null && is_string($type)) {
    //         $payload['request_type'] = strtolower(trim($type));
    //     } elseif ($this->bodyInput('request_type') === null) {
    //         $payload['request_type'] = 'inquiry';
    //     }

    //     if (($email = $this->bodyInput('email')) !== null && is_string($email)) {
    //         $payload['email'] = strtolower(trim($email));
    //     }

    //     if (($notes = $this->bodyInput('notes')) !== null && $this->bodyInput('message') === null) {
    //         $payload['message'] = $notes;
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
        $isLoggedIn = $this->user() !== null;

        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'request_type' => ['required', 'string', Rule::in(PropertyRequest::REQUEST_TYPES)],
            'full_name' => [$isLoggedIn ? 'nullable' : 'required', 'string', 'min:2', 'max:160'],
            'email' => [$isLoggedIn ? 'nullable' : 'required', 'email', 'max:255'],
            'phone' => [$isLoggedIn ? 'nullable' : 'required', 'string', 'min:7', 'max:40'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'offer_amount' => ['nullable', 'integer', 'min:1'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ];
    }
}
