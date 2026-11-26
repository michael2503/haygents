<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReferralResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $referred = $this->resource;
        $commission = $referred->relationLoaded('referralCommission') ? $referred->referralCommission : null;

        return [
            'id' => $referred->id,
            'full_name' => $referred->name,
            'email' => $referred->email,
            'dial_code' => $referred->dial_code,
            'phone' => $referred->phone,
            'account_type' => $referred->account_type,
            'country' => $referred->country,
            'state' => $referred->state,
            'referral_type' => $referred->referral_type,
            'onboarding' => [
                'registration_step' => $referred->registration_step,
                'current_sub_step' => $referred->current_sub_step,
                'registration_completed' => (bool) $referred->registration_completed,
                'approval_status' => $referred->approval_status,
            ],
            'commission' => $commission ? [
                'id' => $commission->id,
                'referral_code_used' => $commission->referral_code_used,
                'commission_rate' => (float) $commission->commission_rate,
                'commission_amount' => (int) $commission->commission_amount,
                'status' => $commission->status,
                'notes' => $commission->notes,
                'created_at' => $commission->created_at?->toIso8601String(),
            ] : null,
            'referred_at' => $referred->created_at?->toIso8601String(),
        ];
    }
}
