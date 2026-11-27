<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $property = $this->resource;

        $photos = array_map(fn (string $path) => asset($path), $property->photos);

        $groupedAmenities = [
            'features' => $property->features ?? [],
            'interior' => $property->interior_features ?? [],
            'power_water' => $property->power_water_features ?? [],
            'security' => $property->security_features ?? [],
            'outdoor' => $property->outdoor_features ?? [],
        ];

        if ($property->relationLoaded('amenities') && $property->amenities->isNotEmpty()) {
            $groupedAmenities = [
                'features' => $property->amenities->where('group', 'feature')->map(fn ($a) => ['id' => $a->id, 'slug' => $a->slug, 'name' => $a->name])->values(),
                'interior' => $property->amenities->where('group', 'interior')->map(fn ($a) => ['id' => $a->id, 'slug' => $a->slug, 'name' => $a->name])->values(),
                'power_water' => $property->amenities->where('group', 'power_water')->map(fn ($a) => ['id' => $a->id, 'slug' => $a->slug, 'name' => $a->name])->values(),
                'security' => $property->amenities->where('group', 'security')->map(fn ($a) => ['id' => $a->id, 'slug' => $a->slug, 'name' => $a->name])->values(),
                'outdoor' => $property->amenities->where('group', 'outdoor')->map(fn ($a) => ['id' => $a->id, 'slug' => $a->slug, 'name' => $a->name])->values(),
            ];
        }

        $askingPrice = $property->asking_price ?: (int) round($property->price / (1 + (($property->platform_fee_percentage ?: 5.0) / 100)));
        $totalPrice = $property->total_price ?: $property->price;
        $feeAmount = $property->platform_fee_amount ?: max(0, $totalPrice - $askingPrice);

        return [
            'id' => $property->id,
            'ref_code' => $property->ref_code,
            'slug' => $property->slug,
            'title' => $property->title,
            'description' => $property->description,
            'purpose' => $property->purpose,
            'category' => $property->relationLoaded('category') && $property->category ? [
                'id' => $property->category->id,
                'slug' => $property->category->slug,
                'name' => $property->category->name,
            ] : ['id' => $property->category_id],
            'house_type' => $property->house_type,
            'location' => [
                'country' => $property->country ?? 'Nigeria',
                'state' => $property->state,
                'city' => $property->city,
                'street_address' => $property->street_address ?? $property->address_area,
                'estate_name' => $property->estate_name,
                'address_area' => $property->address_area,
            ],
            'specs' => [
                'bedrooms' => (int) $property->bedrooms,
                'bathrooms' => (int) $property->bathrooms,
                'toilets' => (int) $property->toilets,
                'parking_spaces' => (int) $property->parking_spaces,
                'land_area_sqm' => (int) ($property->land_area_sqm ?: $property->size_sqm),
                'building_area_sqm' => (int) $property->building_area_sqm,
                'condition' => $property->condition,
                'furnishing' => $property->furnishing,
                'year_built' => $property->year_built,
            ],
            'pricing' => [
                'asking_price' => (int) $askingPrice,
                'platform_fee_percentage' => (float) ($property->platform_fee_percentage ?: 5.0),
                'platform_fee_amount' => (int) $feeAmount,
                'total_price' => (int) $totalPrice,
                'formatted_total_price' => $property->formatted_price,
                'price_period' => $property->price_period,
                'is_negotiable' => (bool) $property->is_negotiable,
            ],
            'amenities' => $groupedAmenities,
            'media' => [
                'image_path_raw' => $property->image_path,
                'photos' => $photos,
                'video_link' => $property->video_link,
            ],
            'listed_by' => [
                'role' => $property->listed_by_role ?? 'owner',
                'user_id' => $property->user_id,
                'owner_name' => $property->relationLoaded('owner') ? $property->owner?->name : null,
                'agent' => $property->relationLoaded('agent') && $property->agent ? [
                    'id' => $property->agent->id,
                    'name' => $property->agent->name,
                    'slug' => $property->agent->slug,
                    'verification_status' => $property->agent->verification_status,
                ] : null,
                'company' => $property->relationLoaded('company') && $property->company ? [
                    'id' => $property->company->id,
                    'name' => $property->company->name,
                    'slug' => $property->company->slug,
                    'verification_status' => $property->company->verification_status,
                ] : null,
            ],
            'account_officer' => $property->accountOfficer ? [
                'id' => $property->accountOfficer->id,
                'name' => $property->accountOfficer->name,
                'staff_role' => $property->accountOfficer->staff_role,
                'email' => $property->accountOfficer->email,
                'dial_code' => $property->accountOfficer->dial_code,
                'phone' => $property->accountOfficer->phone,
            ] : null,
            'approval' => [
                'approval_status' => $property->approval_status ?? 'pending',
                'is_approved' => (bool) $property->is_approved,
                'is_paused' => (bool) ($property->is_paused ?? false),
                'paused_at' => $property->paused_at?->toIso8601String(),
                'verification_status' => $property->verification_status,
                'approved_at' => $property->approved_at?->toIso8601String(),
                'rejection_reason' => $property->rejection_reason,
            ],
            'documents' => $this->canViewPrivateDocuments($request->user(), $property) && $property->relationLoaded('documents')
                ? $property->documents->map(fn ($doc) => [
                    'id' => $doc->id,
                    'document_type' => $doc->document_type,
                    'document_label' => $doc->document_label,
                    'title_subtype' => $doc->title_subtype,
                    'original_filename' => $doc->original_filename,
                    'verification_status' => $doc->verification_status,
                    'uploaded_at' => $doc->created_at?->toIso8601String(),
                ])->values()
                : [],
            'document_summary' => $property->relationLoaded('documents')
                ? $property->documents->map(fn ($doc) => [
                    'document_type' => $doc->document_type,
                    'document_label' => $doc->document_label,
                    'title_subtype' => $doc->title_subtype,
                    'verification_status' => $doc->verification_status,
                ])->values()
                : [],
            'created_at' => $property->created_at?->toIso8601String(),
        ];
    }

    private function canViewPrivateDocuments(?\App\Models\User $viewer, \App\Models\Property $property): bool
    {
        if (!$viewer) {
            return false;
        }

        return $viewer->isSuperAdmin()
            || (int) $viewer->id === (int) $property->user_id
            || (int) $viewer->id === (int) $property->account_officer_id;
    }
}
