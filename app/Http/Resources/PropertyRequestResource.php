<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $req = $this->resource;

        return [
            'id' => $req->id,
            'reference' => $req->reference,
            'request_type' => $req->request_type,
            'status' => $req->status,
            'requester' => [
                'requester_id' => $req->requester_id,
                'full_name' => $req->full_name,
                'email' => $req->email,
                'phone' => $req->phone,
            ],
            'preferred_date' => $req->preferred_date,
            'offer_amount' => $req->offer_amount,
            'message' => $req->message,
            'property' => $req->relationLoaded('property') && $req->property ? [
                'id' => $req->property->id,
                'ref_code' => $req->property->ref_code,
                'title' => $req->property->title,
                'purpose' => $req->property->purpose,
                'city' => $req->property->city,
                'state' => $req->property->state,
                'formatted_total_price' => $req->property->formatted_price,
            ] : ['id' => $req->property_id],
            'account_officer' => $req->relationLoaded('accountOfficer') && $req->accountOfficer ? [
                'id' => $req->accountOfficer->id,
                'name' => $req->accountOfficer->name,
                'staff_role' => $req->accountOfficer->staff_role,
                'email' => $req->accountOfficer->email,
                'dial_code' => $req->accountOfficer->dial_code,
                'phone' => $req->accountOfficer->phone,
            ] : null,
            'submitted_at' => $req->created_at,
            'updated_at' => $req->updated_at,
        ];
    }
}
