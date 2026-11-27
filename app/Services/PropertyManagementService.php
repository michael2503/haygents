<?php

namespace App\Services;

use App\Mail\CreatePropertyEmail;
use App\Models\Category;
use App\Models\City;
use App\Models\Favorite;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\PropertyAmenity;
use App\Models\PropertyDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyManagementService
{
    public const DOCUMENT_LABELS = [
        'title_document' => 'Title Document',
        'registered_survey_plan' => 'Registered Survey Plan',
        'approved_building_plan' => 'Approved Building Plan',
        'letter_of_authority' => 'Letter of Authority',
        'other_document' => 'Supporting Property Document',
    ];

    public function __construct(
        private readonly Base64FileService $base64FileService,
        private readonly UserNotificationService $notificationService,
    )
    {
    }

    public function getPlatformFeePercentage(): float
    {
        return PlatformSetting::getFloat('property_platform_fee_percentage', 5.0);
    }


    public function createProperty(User $user, array $data): Property
    {
        $category = Category::findOrFail($data['category_id']);
        $askingPrice = (int) $data['price'];
        $feePct = $this->getPlatformFeePercentage();
        $feeAmount = (int) round($askingPrice * ($feePct / 100));
        $totalPrice = $askingPrice + $feeAmount;

        // Collect all selected DB-backed amenity IDs across the 5 groups
        $amenityGroups = [
            'feature' => $data['feature_ids'] ?? [],
            'interior' => $data['interior_ids'] ?? [],
            'power_water' => $data['power_water_ids'] ?? [],
            'security' => $data['security_ids'] ?? [],
            'outdoor' => $data['outdoor_ids'] ?? [],
        ];

        $allAmenityIds = collect($amenityGroups)->flatten()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $amenitiesByGroup = PropertyAmenity::whereIn('id', $allAmenityIds)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group');

        // Resolve account officer (user's assigned account officer, or fallback active staff marketer/member)
        $accountOfficerId = $this->resolveAccountOfficerId($user);

        // Build clean title & description if not explicitly supplied
        $title = !empty($data['title'])
            ? trim($data['title'])
            : $this->generateDefaultTitle($category, $data);

        $description = !empty($data['description'])
            ? trim($data['description'])
            : $this->generateDefaultDescription($category, $title, $data);

        $matchedCity = City::whereRaw('LOWER(name) = ?', [strtolower(trim($data['city']))])->first();
        $addressArea = !empty($data['estate_name'])
            ? trim($data['estate_name']) . ', ' . trim($data['street_address'])
            : trim($data['street_address']);

        // Store multiple base64 photos on public disk and JSON-encode paths into image_path
        $storedPhotoPaths = $data['photos'];
        // foreach ($data['photos'] as $index => $photoPayload) {
        //     $stored = $this->base64FileService->store(
        //         $photoPayload,
        //         "properties/{$user->id}/photos",
        //         'public',
        //         null,
        //         Base64FileService::IMAGE_MIMES,
        //         5242880,
        //         "photos.{$index}"
        //     );
        //     $storedPhotoPaths[] = 'storage/' . $stored['path'];
        // }

        $created = DB::transaction(function () use (
            $user,
            $category,
            $matchedCity,
            $accountOfficerId,
            $title,
            $description,
            $addressArea,
            $askingPrice,
            $feePct,
            $feeAmount,
            $totalPrice,
            $data,
            $allAmenityIds,
            $amenitiesByGroup,
            $storedPhotoPaths
        ) {
            $property = Property::create([
                'user_id' => $user->id,
                'slug' => Str::slug($title) . '-' . strtolower(Str::random(6)),
                'title' => $title,
                'category_id' => $category->id,
                'city_id' => $matchedCity?->id,
                'agent_id' => $user->agent?->id,
                'company_id' => $user->company?->id,
                'account_officer_id' => $accountOfficerId,
                'purpose' => $data['purpose'],
                'house_type' => $data['house_type'] ?? null,
                'price' => $totalPrice,
                'asking_price' => $askingPrice,
                'platform_fee_percentage' => $feePct,
                'platform_fee_amount' => $feeAmount,
                'total_price' => $totalPrice,
                'is_negotiable' => (bool) $data['is_negotiable'],
                'price_period' => $data['price_period'] ?? null,
                'bedrooms' => (int) ($data['bedrooms'] ?? 0),
                'bathrooms' => (int) ($data['bathrooms'] ?? 0),
                'toilets' => (int) ($data['toilets'] ?? 0),
                'parking_spaces' => (int) $data['parking_spaces'],
                'size_sqm' => (int) $data['land_area_sqm'],
                'land_area_sqm' => (int) $data['land_area_sqm'],
                'building_area_sqm' => (int) ($data['building_area_sqm'] ?? 0),
                'condition' => $data['condition'],
                'furnishing' => $data['furnishing'],
                'year_built' => !empty($data['year_built']) ? (int) $data['year_built'] : null,
                'country' => trim($data['country']),
                'state' => trim($data['state']),
                'city' => trim($data['city']),
                'street_address' => trim($data['street_address']),
                'estate_name' => !empty($data['estate_name']) ? trim($data['estate_name']) : null,
                'address_area' => Str::limit($addressArea, 250, ''),
                'description' => $description,
                'features' => $amenitiesByGroup->get('feature', collect())->pluck('name')->values()->all(),
                'interior_features' => $amenitiesByGroup->get('interior', collect())->pluck('name')->values()->all(),
                'power_water_features' => $amenitiesByGroup->get('power_water', collect())->pluck('name')->values()->all(),
                'security_features' => $amenitiesByGroup->get('security', collect())->pluck('name')->values()->all(),
                'outdoor_features' => $amenitiesByGroup->get('outdoor', collect())->pluck('name')->values()->all(),
                'image_path' => json_encode($storedPhotoPaths, JSON_UNESCAPED_SLASHES),
                'video_link' => !empty($data['video_link']) ? trim($data['video_link']) : null,
                'listed_by_role' => $data['listed_by_role'],
                'is_featured' => false,
                'verification_status' => 'pending',
                'approval_status' => 'pending',
                'is_approved' => false,
                'ownership_doc_status' => 'pending',
                'location_check_status' => 'pending',
                'title_doc_status' => 'pending',
                'inspection_status' => 'pending',
                'legal_doc_status' => 'pending',
            ]);

            if (!empty($allAmenityIds)) {
                $property->amenities()->sync($allAmenityIds);
            }

            foreach ($data['documents'] as $index => $docItem) {
                // $docType = $docItem['document_type'];
                // $storedDoc = $this->base64FileService->store(
                //     $docItem['file'],
                //     "properties/{$user->id}/{$property->id}/documents",
                //     'local',
                //     null,
                //     Base64FileService::DOCUMENT_MIMES,
                //     5242880,
                //     "documents.{$index}.file"
                // );

                // $label = !empty($docItem['document_label'])
                //     ? trim($docItem['document_label'])
                //     : (self::DOCUMENT_LABELS[$docType] ?? 'Property Document');

                PropertyDocument::create([
                    'property_id' => $property->id,
                    'user_id' => $user->id,
                    'document_type' => $docItem['label'],
                    'document_label' => $docItem['label'],
                    // 'title_subtype' => !empty($docItem['title_subtype']) ? trim($docItem['title_subtype']) : null,
                    'file_path' => $docItem['file'],
                    // 'original_filename' => $storedDoc['original_filename'],
                    // 'mime_type' => $storedDoc['mime_type'],
                    // 'file_size' => $storedDoc['file_size'],
                    'verification_status' => 'pending',
                ]);
            }

            return $property->fresh(['category', 'accountOfficer', 'amenities', 'documents', 'owner', 'agent', 'company']);
        });

        //send email to user.
        $mailData = [
            "fullName" => $user->name,
        ];
        Mail::to($user->email)->send(new CreatePropertyEmail($mailData));

        $this->notificationService->notify(
            $user,
            'property_created',
            'Property Submitted for Approval',
            "Your property \"{$created->title}\" ({$created->ref_code}) has been created and is pending admin approval.",
            [
                'property_id' => $created->id,
                'ref_code' => $created->ref_code,
                'approval_status' => $created->approval_status,
            ]
        );
        return $created;
    }

    public function approveProperty(User $admin, Property $property, ?int $accountOfficerId = null, ?bool $isFeatured = null): Property
    {
        $officerId = $accountOfficerId ?? $property->account_officer_id ?? $this->resolveAccountOfficerId($property->owner);

        if (!$officerId) {
            throw ValidationException::withMessages([
                'account_officer_id' => ['Please assign a staff account officer before approving this property.'],
            ]);
        }

        DB::transaction(function () use ($admin, $property, $officerId, $isFeatured) {
            $update = [
                'account_officer_id' => $officerId,
                'approval_status' => 'approved',
                'is_approved' => true,
                'verification_status' => 'verified',
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ];

            if ($isFeatured !== null) {
                $update['is_featured'] = $isFeatured;
            }

            $property->forceFill($update)->save();
            $property->documents()->update(['verification_status' => 'verified']);
        });

        $approved = $property->fresh(['category', 'accountOfficer', 'amenities', 'documents', 'owner', 'agent', 'company']);

        $this->notificationService->notifyById(
            $approved->user_id,
            'property_approved',
            'Property Approved & Published',
            "Your property \"{$approved->title}\" ({$approved->ref_code}) has been approved by admin and is now live on HAYGENTS.",
            [
                'property_id' => $approved->id,
                'ref_code' => $approved->ref_code,
                'approval_status' => 'approved',
            ]
        );

        return $approved;
    }

    public function rejectProperty(User $admin, Property $property, string $reason): Property
    {
        $cleanReason = trim($reason);
        $property->forceFill([
            'approval_status' => 'rejected',
            'is_approved' => false,
            'verification_status' => 'unverified',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'rejection_reason' => $cleanReason,
        ])->save();

        $rejected = $property->fresh(['category', 'accountOfficer', 'amenities', 'documents', 'owner', 'agent', 'company']);

        $this->notificationService->notifyById(
            $rejected->user_id,
            'property_rejected',
            'Property Submission Rejected',
            "Your property \"{$rejected->title}\" ({$rejected->ref_code}) was not approved. Reason: {$cleanReason}",
            [
                'property_id' => $rejected->id,
                'ref_code' => $rejected->ref_code,
                'approval_status' => 'rejected',
                'rejection_reason' => $cleanReason,
            ]
        );

        return $rejected;
    }

    public function performPropertyAction(User $user, Property $property, string $action): array
    {
        $normalized = strtolower(trim($action));
        if ($normalized === 'resume') {
            $normalized = 'unpause';
        }

        if ($normalized === 'pause') {
            $property->forceFill([
                'is_paused' => true,
                'paused_at' => now(),
            ])->save();

            $fresh = $property->fresh(['category', 'accountOfficer', 'amenities', 'documents', 'owner', 'agent', 'company']);

            $this->notificationService->notify(
                $user,
                'property_paused',
                'Property Paused',
                "Your property \"{$fresh->title}\" ({$fresh->ref_code}) is now paused. No one else can see it until you unpause it.",
                [
                    'property_id' => $fresh->id,
                    'ref_code' => $fresh->ref_code,
                    'is_paused' => true,
                ]
            );

            return [
                'action' => 'pause',
                'message' => 'Property paused successfully. Only you can view it while paused.',
                'property' => $fresh,
            ];
        }

        if ($normalized === 'unpause') {
            $property->forceFill([
                'is_paused' => false,
                'paused_at' => null,
            ])->save();

            $fresh = $property->fresh(['category', 'accountOfficer', 'amenities', 'documents', 'owner', 'agent', 'company']);

            $this->notificationService->notify(
                $user,
                'property_unpaused',
                'Property Resumed',
                "Your property \"{$fresh->title}\" ({$fresh->ref_code}) has been unpaused.",
                [
                    'property_id' => $fresh->id,
                    'ref_code' => $fresh->ref_code,
                    'is_paused' => false,
                ]
            );

            return [
                'action' => 'unpause',
                'message' => 'Property unpaused successfully.',
                'property' => $fresh,
            ];
        }

        $propertyId = $property->id;
        $title = $property->title;
        $refCode = $property->ref_code;

        DB::transaction(function () use ($property, $propertyId) {
            Favorite::where('property_id', $propertyId)->delete();
            $property->delete();
        });

        $this->notificationService->notify(
            $user,
            'property_deleted',
            'Property Deleted',
            "Your property \"{$title}\" ({$refCode}) has been removed from HAYGENTS.",
            [
                'property_id' => $propertyId,
                'ref_code' => $refCode,
                'deleted' => true,
            ]
        );

        return [
            'action' => 'delete',
            'message' => 'Property deleted successfully.',
            'property' => null,
            'deleted_property_id' => $propertyId,
        ];
    }

    private function resolveAccountOfficerId(?User $user): ?int
    {
        if ($user && $user->account_officer_id) {
            return (int) $user->account_officer_id;
        }

        $marketer = User::where('account_type', 'staff')
            ->where('staff_role', 'marketer')
            ->orderBy('id')
            ->first();

        if ($marketer) {
            return $marketer->id;
        }

        return User::where('account_type', 'staff')
            ->orderBy('id')
            ->value('id');
    }

    private function generateDefaultTitle(Category $category, array $data): string
    {
        $bedrooms = (int) ($data['bedrooms'] ?? 0);
        $prefix = $bedrooms > 0 ? "{$bedrooms} Bedroom " : '';
        $type = !empty($data['house_type']) ? $data['house_type'] : $category->name;
        $area = !empty($data['estate_name']) ? $data['estate_name'] : $data['city'];

        return trim("{$prefix}{$type} in {$area}");
    }

    private function generateDefaultDescription(Category $category, string $title, array $data): string
    {
        return "{$title} located at {$data['street_address']}, {$data['city']}, {$data['state']}, {$data['country']}. "
            . "Available for {$data['purpose']} ({$data['condition']}, {$data['furnishing']}). "
            . "Land area: {$data['land_area_sqm']} sqm.";
    }
}
