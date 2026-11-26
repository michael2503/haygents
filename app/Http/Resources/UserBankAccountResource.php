<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserBankAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $account = $this->resource;

        return [
            'id' => $account->id,
            'user_id' => $account->user_id,
            'bank_name' => $account->bank_name,
            'bank_code' => $account->bank_code,
            'account_number' => $account->account_number,
            'masked_account_number' => $this->maskAccountNumber($account->account_number),
            'account_name' => $account->account_name,
            'account_type' => $account->account_type,
            'currency' => $account->currency,
            'is_verified' => (bool) $account->is_verified,
            'created_at' => $account->created_at?->toIso8601String(),
            'updated_at' => $account->updated_at?->toIso8601String(),
        ];
    }

    private function maskAccountNumber(string $number): string
    {
        $len = strlen($number);
        if ($len <= 4) {
            return $number;
        }

        return str_repeat('*', $len - 4) . substr($number, -4);
    }
}
