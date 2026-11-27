<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreatePropertyRequest;
use App\Http\Requests\Api\PropertyActionRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Category;
use App\Models\Property;
use App\Models\PropertyAmenity;
use App\Services\PropertyManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyApiController extends Controller
{
    public function __construct(private readonly PropertyManagementService $propertyService)
    {
    }

    public function createMetadata(): JsonResponse
    {
        $categories = Category::orderBy('sort_order')->get(['id', 'slug', 'name', 'description']);
        $amenities = PropertyAmenity::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'group', 'slug', 'name', 'description'])
            ->groupBy('group');

        return response()->json([
            'success' => true,
            'data' => [
                'purposes' => CreatePropertyRequest::PURPOSES,
                'categories' => $categories,
                'house_types' => CreatePropertyRequest::HOUSE_TYPES,
                'conditions' => CreatePropertyRequest::CONDITIONS,
                'furnishings' => CreatePropertyRequest::FURNISHINGS,
                'platform_fee_percentage' => $this->propertyService->getPlatformFeePercentage(),
                'amenities' => [
                    'features' => $amenities->get('feature', collect())->values(),
                    'interior' => $amenities->get('interior', collect())->values(),
                    'power_water' => $amenities->get('power_water', collect())->values(),
                    'security' => $amenities->get('security', collect())->values(),
                    'outdoor' => $amenities->get('outdoor', collect())->values(),
                ],
                'listed_by_roles' => [
                    ['key' => 'owner', 'label' => 'Property owner', 'requires_letter_of_authority' => false],
                    ['key' => 'representative', 'label' => 'Listing on behalf of the owner', 'requires_letter_of_authority' => true],
                ],
                'document_types' => [
                    [
                        'key' => 'title_document',
                        'label' => 'Title Document',
                        'subtypes' => [
                            'Certificate of Occupancy (C of O)',
                            'Governor\'s Consent',
                            'Deed of Assignment',
                            'Excision / Gazette',
                            'Receipt & Deed of Conveyance',
                        ],
                    ],
                    ['key' => 'registered_survey_plan', 'label' => 'Registered Survey Plan'],
                    ['key' => 'approved_building_plan', 'label' => 'Approved Building Plan'],
                    ['key' => 'letter_of_authority', 'label' => 'Letter of Authority (required if not owner)'],
                    ['key' => 'other_document', 'label' => 'Other Supporting Document'],
                ],
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Property::query()
            ->with(['category', 'accountOfficer', 'amenities', 'owner', 'agent', 'company'])
            ->where('is_approved', true)
            ->where('approval_status', 'approved')
            ->orderBy('id', 'DESC');

        if ($purpose = $request->query('purpose')) {
            $query->where('purpose', strtolower(trim((string) $purpose)));
        }

        if ($category = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', strtolower(trim((string) $category))));
        }

        if ($bedrooms = $request->query('bedrooms')) {
            $query->where('bedrooms', '=', $bedrooms);
        }
        if ($bathrooms = $request->query('bathrooms')) {
            $query->where('bathrooms', '=', $bathrooms);
        }

        if ($country = $request->query('country')) {
            $query->whereRaw('LOWER(country) = ?', [strtolower(trim((string) $country))]);
        }

        if ($state = $request->query('state')) {
            $query->whereRaw('LOWER(state) = ?', [strtolower(trim((string) $state))]);
        }

        if ($city = $request->query('city')) {
            $term = '%' . trim((string) $city) . '%';
            $query->where(fn ($q) => $q->where('city', 'like', $term)->orWhere('address_area', 'like', $term));
        }

        if ($search = $request->query('search')) {
            $kw = '%' . trim((string) $search) . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $kw)
                ->orWhere('address_area', 'like', $kw)
                ->orWhere('city', 'like', $kw)
                ->orWhere('estate_name', 'like', $kw));
        }

        if ($minPrice = $request->query('min_price')) {
            $query->where('price', '>=', (int) $minPrice);
        }

        if ($maxPrice = $request->query('max_price')) {
            $query->where('price', '<=', (int) $maxPrice);
        }

        $properties = $query->orderByDesc('is_featured')->latest()->paginate(15);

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

    public function show(Request $request, Property $property): JsonResponse
    {
        $viewer = $request->user();
        $isCreator = $viewer && (int) $viewer->id === (int) $property->user_id;

        if ($property->is_paused && !$isCreator) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found or currently paused.',
            ], 404);
        }

        if ((!$property->is_approved || $property->approval_status !== 'approved') && !$isCreator) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found or pending admin approval.',
            ], 404);
        }

        $property->load(['category', 'accountOfficer', 'amenities', 'owner', 'agent', 'company']);

        return response()->json([
            'success' => true,
            'data' => new PropertyResource($property),
        ]);
    }

    public function myProperties(Request $request): JsonResponse
    {
        $properties = Property::with(['category', 'accountOfficer', 'amenities', 'documents'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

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

    public function showMyProperty(Request $request, Property $property): JsonResponse
    {
        $user = $request->user();
        $isCreator = (int) $property->user_id === (int) $user->id;

        if ($property->is_paused && !$isCreator) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found.',
            ], 404);
        }

        if (
            !$isCreator &&
            (int) $property->account_officer_id !== (int) $user->id &&
            !$user->isSuperAdmin()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You do not have access to this property.',
            ], 403);
        }

        $property->load(['category', 'accountOfficer', 'amenities', 'documents', 'owner', 'agent', 'company']);

        return response()->json([
            'success' => true,
            'data' => new PropertyResource($property),
        ]);
    }

    public function store(CreatePropertyRequest $request): JsonResponse
    {
        $property = $this->propertyService->createProperty(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Property submitted successfully and is pending admin approval.',
            'data' => new PropertyResource($property),
        ], 201);
    }

    public function action(PropertyActionRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $property = Property::find((int) $validated['property_id']);

        if (!$property) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found.',
            ], 404);
        }

        if ((int) $property->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only the creator of this property can pause, unpause, or delete it.',
            ], 403);
        }

        $result = $this->propertyService->performPropertyAction($user, $property, $validated['action']);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'action' => $result['action'],
                'deleted_property_id' => $result['deleted_property_id'] ?? null,
                'property' => $result['property'] ? new PropertyResource($result['property']) : null,
            ],
        ]);
    }

}
