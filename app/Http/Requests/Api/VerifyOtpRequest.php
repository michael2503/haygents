<?php

namespace App\Http\Requests\Api;

class VerifyOtpRequest extends BaseJsonApiRequest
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
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'The verification OTP must be a 6-digit numeric code.',
        ];
    }
}
