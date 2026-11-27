<?php

namespace App\Http\Requests\Api;

class ChangePasswordRequest extends BaseJsonApiRequest
{
    // protected function prepareForValidation(): void
    // {
    //     $payload = [];

    //     if ($this->bodyInput('password') === null && $this->bodyInput('new_password') !== null) {
    //         $payload['password'] = $this->bodyInput('new_password');
    //     }

    //     if ($this->bodyInput('password_confirmation') === null && $this->bodyInput('new_password_confirmation') !== null) {
    //         $payload['password_confirmation'] = $this->bodyInput('new_password_confirmation');
    //     }

    //     if (!empty($payload)) {
    //         $this->merge($payload);
    //     }
    // }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed', 'different:current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.different' => 'Your new password must be different from your current password.',
            'password.confirmed' => 'New password confirmation does not match.',
        ];
    }
}
