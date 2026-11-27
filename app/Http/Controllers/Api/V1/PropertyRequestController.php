<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SubmitPropertyRequestFormRequest;
use App\Http\Resources\PropertyRequestResource;
use App\Models\Property;
use App\Models\PropertyRequest;
use App\Services\PropertyRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyRequestController extends Controller
{
    public function __construct(private readonly PropertyRequestService $propertyRequestService)
    {
    }

    public function store(SubmitPropertyRequestFormRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $property = Property::with(['owner', 'accountOfficer'])->find((int) $validated['property_id']);

        if (
            !$property ||
            !$property->is_approved ||
            $property->approval_status !== 'approved' ||
            $property->is_paused
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found or currently unavailable for requests.',
            ], 404);
        }

        $propertyRequest = $this->propertyRequestService->submit(
            $property,
            $validated,
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Property request submitted to admin and the listing creator\'s account officer.',
            'data' => new PropertyRequestResource($propertyRequest),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $query = PropertyRequest::query()
            ->with(['property.category', 'accountOfficer']);

        if ($user->isSuperAdmin()) {
            // Super-admin sees all submitted property requests
        } elseif ($user->isStaff()) {
            $query->where(function ($q) use ($user) {
                $q->where('account_officer_id', $user->id)
                    ->orWhere('requester_id', $user->id);
            });
        } else {
            $query->where('requester_id', $user->id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', strtolower(trim((string) $status)));
        }

        if ($propertyId = $request->query('property_id')) {
            $query->where('property_id', (int) $propertyId);
        }

        $requests = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => PropertyRequestResource::collection($requests),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function show(Request $request, PropertyRequest $propertyRequest): JsonResponse
    {
        $user = $request->user();

        if (
            !$user->isSuperAdmin() &&
            (int) $propertyRequest->requester_id !== (int) $user->id &&
            (int) $propertyRequest->account_officer_id !== (int) $user->id
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You do not have access to this property request.',
            ], 403);
        }

        $propertyRequest->load(['property.category', 'accountOfficer']);

        return response()->json([
            'success' => true,
            'data' => new PropertyRequestResource($propertyRequest),
        ]);
    }
}
