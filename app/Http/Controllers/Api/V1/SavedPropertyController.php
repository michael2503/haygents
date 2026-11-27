<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ToggleSavedPropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Favorite;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedPropertyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $favorites = Favorite::query()
            ->where('user_id', $user->id)
            ->whereHas('property', function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where(function ($approved) {
                        $approved->where('is_approved', true)
                            ->where('approval_status', 'approved')
                            ->where('is_paused', false);
                    })->orWhere('user_id', $user->id);
                });
            })
            ->with([
                'property.category',
                'property.accountOfficer',
                'property.amenities',
                'property.owner',
                'property.agent',
                'property.company',
            ])
            ->latest()
            ->paginate($perPage);

        $properties = $favorites->getCollection()
            ->pluck('property')
            ->filter()
            ->values();

        return response()->json([
            'success' => true,
            'data' => PropertyResource::collection($properties),
            'meta' => [
                'current_page' => $favorites->currentPage(),
                'last_page' => $favorites->lastPage(),
                'per_page' => $favorites->perPage(),
                'total' => $favorites->total(),
            ],
        ]);
    }

    // public function save(ToggleSavedPropertyRequest $request): JsonResponse
    // {
    //     $user = $request->user();
    //     $propertyId = (int) $request->validated('property_id');

    //     $property = Property::with(['category', 'accountOfficer', 'amenities', 'owner', 'agent', 'company'])
    //         ->find($propertyId);

    //     if (!$this->canSaveProperty($user, $property)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Property not found or not yet approved for saving.',
    //         ], 404);
    //     }

    //     $favorite = Favorite::firstOrCreate([
    //         'user_id' => $user->id,
    //         'property_id' => $property->id,
    //     ]);

    //     return response()->json([
    //         'success' => true,
    //         'message' => $favorite->wasRecentlyCreated
    //             ? 'Property saved successfully.'
    //             : 'Property is already in your saved list.',
    //         'data' => [
    //             'is_saved' => true,
    //             'property_id' => $property->id,
    //             'property' => new PropertyResource($property),
    //         ],
    //     ], $favorite->wasRecentlyCreated ? 201 : 200);
    // }

    // public function unsave(ToggleSavedPropertyRequest $request): JsonResponse
    // {
    //     $user = $request->user();
    //     $propertyId = (int) $request->validated('property_id');

    //     $deleted = Favorite::where('user_id', $user->id)
    //         ->where('property_id', $propertyId)
    //         ->delete();

    //     return response()->json([
    //         'success' => true,
    //         'message' => $deleted > 0
    //             ? 'Property removed from saved list.'
    //             : 'Property was not in your saved list.',
    //         'data' => [
    //             'is_saved' => false,
    //             'property_id' => $propertyId,
    //         ],
    //     ]);
    // }

    public function destroy(Request $request, int $property): JsonResponse
    {
        $user = $request->user();

        $deleted = Favorite::where('user_id', $user->id)
            ->where('property_id', $property)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => $deleted > 0
                ? 'Property removed from saved list.'
                : 'Property was not in your saved list.',
            'data' => [
                'is_saved' => false,
                'property_id' => $property,
            ],
        ]);
    }

    public function toggle(ToggleSavedPropertyRequest $request): JsonResponse
    {
        $user = $request->user();
        $propertyId = (int) $request->validated('property_id');

        $existing = Favorite::where('user_id', $user->id)
            ->where('property_id', $propertyId)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json([
                'success' => true,
                'message' => 'Property removed from saved list.',
                'data' => [
                    'is_saved' => false,
                    'property_id' => $propertyId,
                ],
            ]);
        }

        $property = Property::with(['category', 'accountOfficer', 'amenities', 'owner', 'agent', 'company'])
            ->find($propertyId);

        if (!$this->canSaveProperty($user, $property)) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found or not yet approved for saving.',
            ], 404);
        }

        Favorite::create([
            'user_id' => $user->id,
            'property_id' => $property->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Property saved successfully.',
            'data' => [
                'is_saved' => true,
                'property_id' => $property->id,
                'property' => new PropertyResource($property),
            ],
        ], 201);
    }

    private function canSaveProperty(\App\Models\User $user, ?Property $property): bool
    {
        if (!$property) {
            return false;
        }

        if ((int) $property->user_id === (int) $user->id) {
            return true;
        }

        return $property->is_approved
            && $property->approval_status === 'approved'
            && !$property->is_paused;
    }
}
