<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApprovePropertyRequest;
use App\Http\Requests\Api\RejectPropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Services\PropertyManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPropertyController extends Controller
{
    public function __construct(private readonly PropertyManagementService $propertyService)
    {
    }

    public function pending(Request $request): JsonResponse
    {
        $properties = Property::with(['category', 'accountOfficer', 'amenities', 'documents', 'owner', 'agent', 'company'])
            ->where('approval_status', 'pending')
            ->where('is_paused', false)
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => PropertyResource::collection($properties),
            'meta' => [
                'current_page' => $properties->currentPage(),
                'last_page' => $properties->lastPage(),
                'total' => $properties->total(),
            ],
        ]);
    }

    public function approve(ApprovePropertyRequest $request, Property $property): JsonResponse
    {
        $validated = $request->validated();

        $approved = $this->propertyService->approveProperty(
            $request->user(),
            $property,
            isset($validated['account_officer_id']) ? (int) $validated['account_officer_id'] : null,
            array_key_exists('is_featured', $validated) ? (bool) $validated['is_featured'] : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Property approved and published to marketplace.',
            'data' => new PropertyResource($approved),
        ]);
    }

    public function reject(RejectPropertyRequest $request, Property $property): JsonResponse
    {
        $validated = $request->validated();

        $rejected = $this->propertyService->rejectProperty(
            $request->user(),
            $property,
            $validated['rejection_reason']
        );

        return response()->json([
            'success' => true,
            'message' => 'Property application rejected.',
            'data' => new PropertyResource($rejected),
        ]);
    }
}
