<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ACCOUNT_TYPES = [
        'agent',
        'property-owner',
        'customer',
        'company',
        'professional',
        'lawyer',
        'surveyor',
        'valuer',
        'super-admin',
        'staff',
    ];

    public const PUBLIC_REGISTER_TYPES = [
        'agent',
        'property-owner',
        'customer',
        'company',
        'professional',
        'lawyer',
        'surveyor',
        'valuer',
    ];

    public const STAFF_ROLES = [
        'valuer',
        'lawyer',
        'marketer',
        'surveyor',
    ];

    public const PARTNER_ACCOUNT_TYPES = [
        'agent',
        'company',
        'professional',
        'lawyer',
        'surveyor',
        'valuer',
    ];

    public const PROFESSIONAL_ACCOUNT_TYPES = [
        'professional',
        'lawyer',
        'surveyor',
        'valuer',
    ];

    protected $fillable = [
        "name",
        "email",
        "password",
        "api_token",
        "account_type",
        "staff_role",
        'admin_role_id',
        'team_area',
        'staff_status',
        "last_active_at",
        "custom_permissions",
        "dial_code",
        "phone",
        "country",
        "state",
        'lga',
        'avatar_path',
        'referral_code',
        'referred_by_id',
        'account_officer_id',
        'referral_type',
        'terms_accepted_at',
        'email_verified_at',
        'phone_verified_at',
        'two_factor_enabled',
        'two_factor_enabled_at',
        'registration_step',
        'current_sub_step',
        'registration_completed',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',


        "role",
         "email_verified", "email_verified_at", "status", "suspense_reason",
        "remember_token", "token_time", "two_fa", "last_login"
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'two_factor_enabled_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'approved_at' => 'datetime',
            'last_active_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'registration_completed' => 'boolean',
            'custom_permissions' => 'array',
            'password' => 'hashed',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_id');
    }

    public function accountOfficer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'account_officer_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function verificationCodes(): HasMany
    {
        return $this->hasMany(VerificationCode::class);
    }

    public function kycVerification(): HasOne
    {
        return $this->hasOne(UserKycVerification::class);
    }

    public function professionalProfile(): HasOne
    {
        return $this->hasOne(ProfessionalProfile::class);
    }

    public function professional(): HasOne
    {
        return $this->hasOne(Professional::class);
    }

    public function agent(): HasOne
    {
        return $this->hasOne(Agent::class);
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProfessionalDocument::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by_id');
    }

    public function referralCommission(): HasOne
    {
        return $this->hasOne(ReferralCommission::class, 'referred_user_id');
    }

    public function referralCommissionsEarned(): HasMany
    {
        return $this->hasMany(ReferralCommission::class, 'referrer_user_id');
    }

    public function bankAccount(): HasOne
    {
        return $this->hasOne(UserBankAccount::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function propertyRequests(): HasMany
    {
        return $this->hasMany(PropertyRequest::class, 'requester_id');
    }

    public function assignedPropertyRequests(): HasMany
    {
        return $this->hasMany(PropertyRequest::class, 'account_officer_id');
    }

    public function adminRole(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'user_id');
    }

    public function internalNotes(): HasMany
    {
        return $this->hasMany(UserInternalNote::class, 'user_id');
    }

    public function requiresAdminApproval(): bool
    {
        return in_array($this->account_type, self::PARTNER_ACCOUNT_TYPES, true);
    }

    public function isProfessionalAccount(): bool
    {
        return in_array($this->account_type, self::PROFESSIONAL_ACCOUNT_TYPES, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->account_type === 'super-admin';
    }

    public function isStaff(): bool
    {
        return $this->account_type === 'staff';
    }

    public function canAccessAdminPortal(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->isStaff() && ($this->staff_status ?? 'active') !== 'suspended';
    }

    public function hasAdminPermission(string $area, string $action = 'view'): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (!$this->canAccessAdminPortal()) {
            return false;
        }

        $areaConfig = AdminRole::PERMISSION_AREAS[$area] ?? null;
        if (!$areaConfig || !in_array($action, $areaConfig['actions'], true)) {
            return false;
        }

        $custom = $this->custom_permissions ?? null;
        if (is_array($custom) && isset($custom[$area]) && array_key_exists($action, $custom[$area])) {
            return (bool) $custom[$area][$action];
        }

        if ($this->adminRole) {
            return $this->adminRole->hasPermission($area, $action);
        }

        return $area === 'overview' && $action === 'view';
    }

    public function adminRoleName(): string
    {
        if ($this->isSuperAdmin()) {
            return 'Super Admin';
        }

        if ($this->adminRole) {
            return $this->adminRole->name;
        }

        return ucfirst(str_replace(['-', '_'], ' ', (string) ($this->staff_role ?: 'Staff')));
    }

     public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $letters .= strtoupper(substr($part, 0, 1));
            }
        }

        return $letters !== '' ? $letters : 'HG';
    }

    public function canAccessDashboard(): bool
    {
        if ($this->isSuperAdmin() || $this->isStaff()) {
            return true;
        }

        // || $this->phone_verified_at === null
        if ($this->email_verified_at === null) {
            return false;
        }

        if (!$this->registration_completed) {
            return false;
        }

        if ($this->requiresAdminApproval()) {
            return $this->approval_status === 'approved';
        }

        return true;
    }

    public function onboardingState(): array
    {
        return [
            'account_type' => $this->account_type,
            'staff_role' => $this->staff_role,
            'registration_step' => $this->registration_step,
            'current_sub_step' => $this->current_sub_step,
            'registration_completed' => (bool) $this->registration_completed,
            'email_verified' => $this->email_verified_at !== null,
            'phone_verified' => $this->phone_verified_at !== null,
            'two_factor_enabled' => (bool) $this->two_factor_enabled,
            'requires_admin_approval' => $this->requiresAdminApproval(),
            'approval_status' => $this->approval_status,
            'rejection_reason' => $this->rejection_reason,
            'can_access_dashboard' => $this->canAccessDashboard(),
            'referral_code' => $this->referral_code,
            'referral_type' => $this->referral_type,
            'account_officer' => $this->accountOfficer ? [
                'id' => $this->accountOfficer->id,
                'name' => $this->accountOfficer->name,
                'staff_role' => $this->accountOfficer->staff_role,
                'email' => $this->accountOfficer->email,
                'phone' => $this->accountOfficer->phone,
            ] : null,
        ];
    }

    // public function professional() {
    //     return $this->hasOne(Professional::class, 'user_id');
    // }

    // public function agent() {
    //     return $this->hasOne(Agent::class, 'user_id');
    // }

    // public function company() {
    //     return $this->hasOne(Company::class, 'user_id');
    // }

    // public function isSuperAdmin(): bool {
    //     return $this->role === "superadmin";
    // }

    // public function isSurveyor(): bool {
    //     return $this->role === "surveyor";
    // }

    // public function isAgent(): bool {
    //     return $this->role === "agent";
    // }

    // public function isCompany(): bool {
    //     return $this->role === "company";
    // }

    // public function isLawyer(): bool {
    //     return $this->role === "lawyer";
    // }

    // public function isValuer(): bool {
    //     return $this->role === "valuer";
    // }

    // public function isProfessional(): bool {
    //     return in_array(strtolower($this->role ?? ''), [
    //         'lawyer', 'surveyor', 'valuer'
    //     ]);
    // }






}
