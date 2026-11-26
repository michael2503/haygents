<?php

namespace App\Http\Requests\Api;

use App\Models\Category;
use App\Rules\JsonBase64File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreatePropertyRequest extends BaseJsonApiRequest
{
    public const PURPOSES = ['sale', 'rent', 'lease', 'shortlet'];

    public const HOUSE_TYPES = [
        'Detached',
        'Detached Duplex',
        'Semi-Detached Duplex',
        'Terraced Duplex',
        'Bungalow',
        'Mansion',
        'Townhouse',
        'Maisonette',
        'Penthouse',
        'Villa',
        'Cottage',
        'Block of Flats',
    ];

    public const CONDITIONS = [
        'New build',
        'Renovated',
        'Good',
        'Fair',
        'Needs some work',
        'Under construction',
    ];

    public const FURNISHINGS = [
        'Unfurnished',
        'Semi-furnished',
        'Furnished',
    ];

    public const DOCUMENT_TYPES = [
        'title_document',
        'registered_survey_plan',
        'approved_building_plan',
        'letter_of_authority',
        'other_document',
    ];

    private ?Category $resolvedCategory = null;

    // protected function prepareForValidation(): void
    // {
    //     $payload = [];

    //     if (($purpose = $this->bodyInput('purpose')) !== null && is_string($purpose)) {
    //         $payload['purpose'] = strtolower(trim($purpose));
    //     }

    //     // Support category_id or category slug/name
    //     $catId = $this->bodyInput('category_id');
    //     $catSlug = $this->bodyInput('category') ?? $this->bodyInput('category_slug');
    //     if ($catId !== null && is_numeric($catId)) {
    //         $this->resolvedCategory = Category::find((int) $catId);
    //     } elseif (is_string($catSlug) && trim($catSlug) !== '') {
    //         $normalizedSlug = $this->normalizeCategorySlug($catSlug);
    //         $this->resolvedCategory = Category::where('slug', $normalizedSlug)->first();
    //         if ($this->resolvedCategory) {
    //             $payload['category_id'] = $this->resolvedCategory->id;
    //         }
    //     }

    //     // Normalize city / lga
    //     if (($this->bodyInput('city') === null || $this->bodyInput('city') === '') && $this->bodyInput('lga') !== null) {
    //         $payload['city'] = trim((string) $this->bodyInput('lga'));
    //     }

    //     // Normalize condition & furnishing casing
    //     if (($cond = $this->bodyInput('condition')) !== null && is_string($cond)) {
    //         $payload['condition'] = $this->matchCaseInsensitive($cond, self::CONDITIONS) ?? trim($cond);
    //     }

    //     if (($furn = $this->bodyInput('furnishing')) !== null && is_string($furn)) {
    //         $payload['furnishing'] = $this->matchCaseInsensitive($furn, self::FURNISHINGS) ?? trim($furn);
    //     }

    //     if (($houseType = $this->bodyInput('house_type')) !== null && is_string($houseType)) {
    //         $payload['house_type'] = $this->matchCaseInsensitive($houseType, self::HOUSE_TYPES) ?? trim($houseType);
    //     }

    //     // Normalize who is listing
    //     if (($listedBy = $this->bodyInput('listed_by_role')) !== null && is_string($listedBy)) {
    //         $normalizedRole = strtolower(trim($listedBy));
    //         $payload['listed_by_role'] = match ($normalizedRole) {
    //             'owner', 'property_owner', 'property-owner' => 'owner',
    //             'representative', 'behalf_of_owner', 'on_behalf_of_owner', 'someone_on_behalf_of_owner', 'agent' => 'representative',
    //             default => $normalizedRole,
    //         };
    //     }

    //     // Accept alias keys for amenity ID arrays (e.g. features -> feature_ids, interior -> interior_ids)
    //     $aliasMap = [
    //         'features' => 'feature_ids',
    //         'interior' => 'interior_ids',
    //         'power_water' => 'power_water_ids',
    //         'security' => 'security_ids',
    //         'outdoor' => 'outdoor_ids',
    //     ];
    //     foreach ($aliasMap as $alias => $target) {
    //         if ($this->bodyInput($target) === null && is_array($this->bodyInput($alias))) {
    //             $payload[$target] = $this->bodyInput($alias);
    //         }
    //     }

    //     if (!empty($payload)) {
    //         $this->merge($payload);
    //     }
    // }

    public function rules(): array
    {
        $isHousesCategory = $this->resolvedCategory?->slug === 'houses';
        $isLandCategory = in_array($this->resolvedCategory?->slug, ['land', 'land-plots'], true);
        $maxYear = (int) date('Y') + 2;

        return [
            'title' => ['nullable', 'string', 'min:4', 'max:255'],
            'description' => ['nullable', 'string', 'min:10', 'max:5000'],
            'purpose' => ['required', 'string', Rule::in(self::PURPOSES)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'house_type' => [
                $isHousesCategory ? 'required' : 'nullable',
                'string',
                Rule::in(self::HOUSE_TYPES),
            ],
            'country' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:255'],
            'estate_name' => ['nullable', 'string', 'max:160'],

            'bedrooms' => [$isLandCategory ? 'nullable' : 'required', 'integer', 'min:0', 'max:100'],
            'bathrooms' => [$isLandCategory ? 'nullable' : 'required', 'integer', 'min:0', 'max:100'],
            'toilets' => [$isLandCategory ? 'nullable' : 'required', 'integer', 'min:0', 'max:100'],
            'parking_spaces' => ['nullable', 'integer', 'min:0', 'max:200'],
            'land_area_sqm' => ['required', 'integer', 'min:1', 'max:10000000'],
            'building_area_sqm' => [$isLandCategory ? 'nullable' : 'required', 'integer', 'min:0', 'max:10000000'],

            'condition' => ['required', 'string', Rule::in(self::CONDITIONS)],
            'furnishing' => ['required', 'string', Rule::in(self::FURNISHINGS)],
            'year_built' => ['nullable', 'integer', 'min:1900', "max:{$maxYear}"],

            'price' => ['required', 'integer', 'min:1000'],
            'price_period' => ['nullable', 'string', Rule::in(['year', 'month', 'week', 'night', 'day'])],
            'is_negotiable' => ['required', 'boolean'],

            'feature_ids' => ['nullable', 'array'],
            'feature_ids.*' => [
                'required',
                'integer',
                Rule::exists('property_amenities', 'id')->where(fn ($q) => $q->where('group', 'feature')->where('is_active', true)),
            ],
            'interior_ids' => ['nullable', 'array'],
            'interior_ids.*' => [
                'required',
                'integer',
                Rule::exists('property_amenities', 'id')->where(fn ($q) => $q->where('group', 'interior')->where('is_active', true)),
            ],
            'power_water_ids' => ['nullable', 'array'],
            'power_water_ids.*' => [
                'required',
                'integer',
                Rule::exists('property_amenities', 'id')->where(fn ($q) => $q->where('group', 'power_water')->where('is_active', true)),
            ],
            'security_ids' => ['nullable', 'array'],
            'security_ids.*' => [
                'required',
                'integer',
                Rule::exists('property_amenities', 'id')->where(fn ($q) => $q->where('group', 'security')->where('is_active', true)),
            ],
            'outdoor_ids' => ['nullable', 'array'],
            'outdoor_ids.*' => [
                'required',
                'integer',
                Rule::exists('property_amenities', 'id')->where(fn ($q) => $q->where('group', 'outdoor')->where('is_active', true)),
            ],

            'photos' => ['required', 'array', 'min:1', 'max:20'],
            'photos.*' => ['required'],
            'video_link' => [
                'nullable',
                'url',
                'max:500',
                'regex:/^https?:\/\//i',
            ],

            'listed_by_role' => ['required', 'string', Rule::in(['owner', 'representative'])],

            'documents' => ['required', 'array', 'min:1', 'max:20'],
            'documents.*.label' => ['required', 'string', 'max:160'],
            // 'documents.*.document_type' => ['required', 'string', Rule::in(self::DOCUMENT_TYPES)],
            // 'documents.*.title_subtype' => ['nullable', 'string', 'max:120'],
            'documents.*.file' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        // $validator->after(function (Validator $validator) {
        //     $listedBy = $this->bodyInput('listed_by_role');
        //     $documents = $this->bodyInput('documents');

        //     if ($listedBy === 'representative' && is_array($documents)) {
        //         $hasAuthorityLetter = collect($documents)
        //             ->contains(fn ($doc) => is_array($doc) && ($doc['document_type'] ?? null) === 'letter_of_authority');

        //         if (!$hasAuthorityLetter) {
        //             $validator->errors()->add(
        //                 'documents',
        //                 'A Letter of Authority document is required when listing a property on behalf of the owner.'
        //             );
        //         }
        //     }
        // });
    }

    public function messages(): array
    {
        return [
            'house_type.required' => 'Please select the house type when listing under the Houses category.',
            'video_link.regex' => 'Video link must be a valid http or https URL.',
            'photos.required' => 'Please upload at least one property photograph.',
            'documents.required' => 'Please upload at least one property document (e.g. Title document, Survey plan, or Building plan).',
        ];
    }

    private function normalizeCategorySlug(string $raw): string
    {
        $slug = strtolower(trim($raw));

        return match ($slug) {
            'house', 'houses' => 'houses',
            'flat', 'flats', 'apartment', 'apartments', 'flats & apartments', 'flats-apartments', 'flats-and-apartments' => 'apartments',
            'land', 'land & plots', 'land-plots', 'land-and-plots' => 'land-plots',
            'commercial', 'commercial properties', 'commercial-properties' => 'commercial',
            'shortlet', 'shortlets', 'shortlet-apartments' => 'shortlets',
            'office', 'office-space', 'office-spaces' => 'office-spaces',
            default => $slug,
        };
    }

    private function matchCaseInsensitive(string $value, array $options): ?string
    {
        $target = strtolower(trim($value));
        foreach ($options as $option) {
            if (strtolower($option) === $target) {
                return $option;
            }
        }

        return null;
    }
}
