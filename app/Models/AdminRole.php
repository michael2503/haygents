<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminRole extends Model
{
    public const ACTIONS = [
        'view' => 'View',
        'create_edit' => 'Create or edit',
        'approve' => 'Approve',
        'override' => 'Override',
        'export' => 'Export',
    ];

    public const PERMISSION_AREAS = [
        'overview' => ['label' => 'Overview', 'actions' => ['view', 'export']],
        'users' => ['label' => 'Users & organisations', 'actions' => ['view', 'create_edit', 'export']],
        'kyc' => ['label' => 'KYC & verification', 'actions' => ['view', 'create_edit', 'approve', 'export']],
        'properties' => ['label' => 'Properties', 'actions' => ['view', 'create_edit', 'approve', 'override', 'export']],
        'assignments' => ['label' => 'Assignments', 'actions' => ['view', 'create_edit', 'override', 'export']],
        'requests' => ['label' => 'Requests', 'actions' => ['view', 'create_edit', 'approve', 'override', 'export']],
        'conversations' => ['label' => 'Conversations', 'actions' => ['view', 'create_edit', 'export']],
        'professional_services' => ['label' => 'Professional services', 'actions' => ['view', 'create_edit', 'approve', 'override', 'export']],
        'finance' => ['label' => 'Finance', 'actions' => ['view', 'create_edit', 'approve', 'override', 'export']],
        'disputes' => ['label' => 'Disputes & support', 'actions' => ['view', 'create_edit', 'approve', 'override', 'export']],
        'website_content' => ['label' => 'Website content', 'actions' => ['view', 'create_edit', 'approve', 'export']],
        'reports' => ['label' => 'Reports', 'actions' => ['view', 'export']],
        'staff_roles' => ['label' => 'Staff & roles', 'actions' => ['view', 'create_edit', 'export']],
        'settings' => ['label' => 'Settings', 'actions' => ['view', 'create_edit']],
        'audit_log' => ['label' => 'Audit log', 'actions' => ['view', 'export']],
    ];

    protected $fillable = [
        'slug',
        'name',
        'description',
        'is_system',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'admin_role_id');
    }

    public function hasPermission(string $area, string $action = 'view'): bool
    {
        if ($this->slug === 'super-admin') {
            return true;
        }

        $areaConfig = self::PERMISSION_AREAS[$area] ?? null;
        if (!$areaConfig || !in_array($action, $areaConfig['actions'], true)) {
            return false;
        }

        $matrix = $this->permissions ?? [];

        return (bool) ($matrix[$area][$action] ?? false);
    }

    public static function buildMatrix(array $overrides = [], bool $allTrue = false): array
    {
        $matrix = [];
        foreach (self::PERMISSION_AREAS as $area => $meta) {
            $matrix[$area] = [];
            foreach ($meta['actions'] as $action) {
                $matrix[$area][$action] = $allTrue
                    ? true
                    : (bool) ($overrides[$area][$action] ?? false);
            }
        }

        return $matrix;
    }
}
