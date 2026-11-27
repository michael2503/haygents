<?php

namespace App\Http\Requests\Api;

class TwoFactorLoginRequest extends BaseJsonApiRequest
{
    // protected function prepareForValidation(): void
    // {
    //     $code = $this->bodyInput('code') ?? $this->bodyInput('otp');
    //     if ($code !== null && is_scalar($code)) {
    //         $this->merge(['code' => preg_replace('/\s+/', '', (string) $code)]);
    //     }
    // }

    public function rules(): array
    {
        return [
            'challenge_token' => ['required', 'string', 'min:20'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
