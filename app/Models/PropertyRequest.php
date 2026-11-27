<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyRequest extends Model
{
    public const REQUEST_TYPES = [
        'inquiry',
        'inspection',
        'purchase',
        'rent',
        'lease',
        'shortlet',
    ];

    public const STATUSES = [
        'pending',
        'in_review',
        'contacted',
        'completed',
        'cancelled',
    ];

    protected $fillable = [
        'reference',
        'property_id',
        'requester_id',
        'property_owner_id',
        'account_officer_id',
        'request_type',
        'full_name',
        'email',
        'phone',
        'preferred_date',
        'offer_amount',
        'message',
        'status',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'offer_amount' => 'integer',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function propertyOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'property_owner_id');
    }

    public function accountOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_officer_id');
    }
}
