<?php

namespace App\Http\Requests\Api;

use App\Rules\JsonBase64File;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends BaseJsonApiRequest
{
    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->bodyInput('full_name') === null && $this->bodyInput('name') !== null) {
            $payload['full_name'] = $this->bodyInput('name');
        }

        if ($this->bodyInput('profile_photo') === null && $this->bodyInput('avatar') !== null) {
            $payload['profile_photo'] = $this->bodyInput('avatar');
        }

        if (($email = $this->bodyInput('email')) !== null && is_string($email)) {
            $payload['email'] = strtolower(trim($email));
        }

        if (($dialCode = $this->bodyInput('dial_code')) !== null && is_string($dialCode)) {
            $payload['dial_code'] = trim($dialCode);
        }

        if (($phone = $this->bodyInput('phone')) !== null && is_scalar($phone)) {
            $payload['phone'] = preg_replace('/\s+/', '', (string) $phone);
        }

        if (!empty($payload)) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'full_name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'dial_code' => ['sometimes', 'required', 'string', 'max:10'],
            'phone' => ['sometimes', 'required', 'string', 'min:7', 'max:25', Rule::unique('users', 'phone')->ignore($userId)],
            'country' => ['sometimes', 'required', 'string', 'max:100'],
            'state' => ['sometimes', 'required', 'string', 'max:100'],
            'lga' => ['sometimes', 'required', 'string', 'max:120'],
            'profile_photo' => ['nullable', JsonBase64File::image()],
            'display_name' => ['sometimes', 'nullable', 'string', 'min:2', 'max:160'],
            'main_area' => ['sometimes', 'nullable', 'string', 'max:160'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'years_exp' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:80'],
        ];
    }
}
