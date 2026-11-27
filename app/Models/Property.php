<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{

    protected $fillable = [
        'user_id', 'slug', 'title', 'category_id', 'city_id', 'agent_id', 'company_id', 'account_officer_id',
        'purpose', 'house_type', 'price', 'asking_price', 'platform_fee_percentage', 'platform_fee_amount',
        'total_price', 'is_negotiable', 'price_period', 'bedrooms', 'bathrooms', 'toilets',
        'parking_spaces', 'size_sqm', 'land_area_sqm', 'building_area_sqm', 'condition',
        'address_area', 'country', 'city', 'state', 'street_address', 'estate_name', 'description',
        'features', 'interior_features', 'power_water_features', 'security_features', 'outdoor_features',
        'furnishing', 'year_built', 'image_path', 'video_link', 'listed_by_role',
        'is_featured', 'verification_status', 'approval_status', 'is_approved', 'is_paused', 'paused_at',
        'approved_by', 'approved_at', 'rejection_reason', 'ownership_doc_status', 'location_check_status',
        'title_doc_status', 'inspection_status', 'legal_doc_status',
    ];

    protected $casts = [
        'features' => 'array',
        'interior_features' => 'array',
        'power_water_features' => 'array',
        'security_features' => 'array',
        'outdoor_features' => 'array',
        'is_featured' => 'boolean',
        'is_negotiable' => 'boolean',
        'is_approved' => 'boolean',
        'is_paused' => 'boolean',
        'platform_fee_percentage' => 'float',
        'approved_at' => 'datetime',
        'paused_at' => 'datetime',
    ];


    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function accountOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_officer_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cityRecord(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(PropertyAmenity::class, 'property_amenity_property');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PropertyDocument::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(InspectionRequest::class);
    }

    public function propertyRequests(): HasMany
    {
        return $this->hasMany(PropertyRequest::class);
    }

    public function scopeVisibleInMarketplace($query)
    {
        return $query->where('is_approved', true)
            ->where('approval_status', 'approved')
            ->where('is_paused', false);
    }

    /**
     * Supports both JSON-encoded array inside image_path and legacy single-path strings.
     */
    public function getPhotosAttribute(): array
    {
        $raw = trim((string) $this->attributes['image_path'] ?? '');
        if ($raw === '') {
            return [];
        }

        if (str_starts_with($raw, '[')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map(fn ($item) => is_string($item) ? trim($item) : '', $decoded)));
            }
        }

        return [$raw];
    }

    public function getPrimaryImageAttribute(): string
    {
        return $this->photos[0] ?? 'assets/images/prop_lekki_duplex.jpg';
    }

    public function getFormattedPriceAttribute(): string
    {
        return '₦' . number_format($this->total_price ?: $this->price);
    }

    public function getRefCodeAttribute(): string
    {
        $c = strtolower((string) $this->city);
        $code = str_contains($c, 'lagos') ? 'LK'
            : (str_contains($c, 'abuja') ? 'AB'
            : (str_contains($c, 'port') ? 'PH'
            : (str_contains($c, 'ibadan') ? 'IB' : 'NG')));
        return 'HGT-' . $code . '-' . (20400 + (int) $this->id);
    }
}
