<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class SaveBankAccountRequest extends BaseJsonApiRequest
{
    // protected function prepareForValidation(): void
    // {
    //     $payload = [];

    //     if (($accountNumber = $this->bodyInput('account_number')) !== null && is_scalar($accountNumber)) {
    //         $payload['account_number'] = preg_replace('/\s+/', '', (string) $accountNumber);
    //     }

    //     if (($accountType = $this->bodyInput('account_type')) !== null && is_string($accountType)) {
    //         $payload['account_type'] = strtolower(trim($accountType));
    //     }

    //     if (($currency = $this->bodyInput('currency')) !== null && is_string($currency)) {
    //         $payload['currency'] = strtoupper(trim($currency));
    //     }

    //     if (!empty($payload)) {
    //         $this->merge($payload);
    //     }
    // }

    public function rules(): array
    {
        return [
            'bank_name' => ['required', 'string', 'min:2', 'max:120'],
            'bank_code' => ['nullable', 'string', 'max:30'],
            'account_number' => ['required', 'string', 'regex:/^\d{8,20}$/'],
            'account_name' => ['required', 'string', 'min:2', 'max:160'],
            'account_type' => ['nullable', 'string', Rule::in(['savings', 'current'])],
            'currency' => ['nullable', 'string', 'size:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'account_number.regex' => 'Account number must contain between 8 and 20 digits.',
        ];
    }
}
