<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserKycVerification extends Model
{
    protected $fillable = [
        'user_id',
        'legal_full_name',
        'date_of_birth',
        'id_type',
        'id_number',
        'id_front_path',
        'id_back_path',
        'proof_of_address_type',
        'bill_date',
        'proof_of_address_path',
        'passport_photo_path',
        'passport_capture_source',
        'identity_status',
        'reviewer_id',
        'reviewer_notes',
        'resubmission_reason',
        'reviewed_at',
        'legal_details_completed_at',
        'government_id_completed_at',
        'proof_of_address_completed_at',
        'passport_photo_completed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'bill_date' => 'date',
            'reviewed_at' => 'datetime',
            'legal_details_completed_at' => 'datetime',
            'government_id_completed_at' => 'datetime',
            'proof_of_address_completed_at' => 'datetime',
            'passport_photo_completed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

}
