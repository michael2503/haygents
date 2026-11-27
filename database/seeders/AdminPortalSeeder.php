<?php

namespace Database\Seeders;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminPortalSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => 'super-admin',
                'name' => 'Super Admin',
                'description' => 'Full platform access across all operations, KYC, finance, settings, and staff roles.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([], true),
            ],
            [
                'slug' => 'operations-admin',
                'name' => 'Operations Admin',
                'description' => 'Runs day-to-day operations. Cannot change fees, staff or roles. Users & KYC require explicit Super Admin access.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([
                    'overview' => ['view' => true, 'export' => true],
                    'properties' => ['view' => true, 'create_edit' => true, 'approve' => true, 'override' => true, 'export' => true],
                    'assignments' => ['view' => true, 'create_edit' => true, 'override' => true, 'export' => true],
                    'requests' => ['view' => true, 'create_edit' => true, 'approve' => true, 'export' => true],
                    'conversations' => ['view' => true, 'create_edit' => true],
                    'professional_services' => ['view' => true, 'create_edit' => true, 'approve' => true, 'export' => true],
                    'disputes' => ['view' => true, 'create_edit' => true, 'approve' => true, 'export' => true],
                    'website_content' => ['view' => true, 'create_edit' => true, 'approve' => true],
                    'reports' => ['view' => true, 'export' => true],
                    'audit_log' => ['view' => true, 'export' => true],
                ]),
            ],
            [
                'slug' => 'kyc-officer',
                'name' => 'KYC Officer',
                'description' => 'Identity and document compliance team. Enable Users & KYC permissions below when onboarding officers.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([
                    'overview' => ['view' => true],
                    'requests' => ['view' => true],
                    'reports' => ['view' => true],
                ]),
            ],
            [
                'slug' => 'finance-officer',
                'name' => 'Finance Officer',
                'description' => 'Handles payouts, bank verification, and transaction reconciliation.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([
                    'overview' => ['view' => true, 'export' => true],
                    'finance' => ['view' => true, 'create_edit' => true, 'approve' => true, 'export' => true],
                    'reports' => ['view' => true, 'export' => true],
                ]),
            ],
            [
                'slug' => 'customer-support',
                'name' => 'Customer Support',
                'description' => 'Assists buyers, tenants, and partners with inquiries and disputes.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([
                    'overview' => ['view' => true],
                    'requests' => ['view' => true, 'create_edit' => true],
                    'conversations' => ['view' => true, 'create_edit' => true],
                    'disputes' => ['view' => true, 'create_edit' => true],
                ]),
            ],
            [
                'slug' => 'marketer',
                'name' => 'Marketer',
                'description' => 'Field account officer managing client properties, inspections, and referrals.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([
                    'overview' => ['view' => true],
                    'properties' => ['view' => true, 'create_edit' => true, 'approve' => true],
                    'assignments' => ['view' => true],
                    'requests' => ['view' => true, 'create_edit' => true],
                    'conversations' => ['view' => true, 'create_edit' => true],
                ]),
            ],
            [
                'slug' => 'valuer',
                'name' => 'Valuer',
                'description' => 'In-house valuation team reviewing property market pricing and valuation reports.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([
                    'overview' => ['view' => true],
                    'properties' => ['view' => true],
                    'professional_services' => ['view' => true, 'create_edit' => true],
                ]),
            ],
            [
                'slug' => 'internal-surveyor',
                'name' => 'Internal surveyor',
                'description' => 'In-house survey team checking boundary plans and coordinates.',
                'is_system' => true,
                'permissions' => AdminRole::buildMatrix([
                    'overview' => ['view' => true],
                    'properties' => ['view' => true],
                    'professional_services' => ['view' => true, 'create_edit' => true],
                ]),
            ],
        ];

        $roleRecords = [];
        foreach ($roles as $role) {
            $roleRecords[$role['slug']] = AdminRole::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }

        // Link any existing super-admin or staff accounts to matching AdminRole records
        User::where('account_type', 'super-admin')
            ->whereNull('admin_role_id')
            ->update(['admin_role_id' => $roleRecords['super-admin']->id]);

        $staffMap = [
            'marketer' => 'marketer',
            'valuer' => 'valuer',
            'surveyor' => 'internal-surveyor',
            'lawyer' => 'operations-admin',
        ];
        foreach ($staffMap as $staffRole => $slug) {
            if (isset($roleRecords[$slug])) {
                User::where('account_type', 'staff')
                    ->where('staff_role', $staffRole)
                    ->whereNull('admin_role_id')
                    ->update(['admin_role_id' => $roleRecords[$slug]->id]);
            }
        }

        // Optional env-configured initial Super Admin seed for automated deployments
        $seedEmail = env('ADMIN_SEED_EMAIL');
        $seedPass = env('ADMIN_SEED_PASSWORD');
        if ($seedEmail && $seedPass && !User::where('email', strtolower($seedEmail))->exists()) {
            User::create([
                'name' => env('ADMIN_SEED_NAME', 'Ngozi Obi'),
                'email' => strtolower(trim($seedEmail)),
                'password' => Hash::make($seedPass),
                'account_type' => 'super-admin',
                'admin_role_id' => $roleRecords['super-admin']->id,
                'team_area' => 'Operations HQ, Lagos',
                'staff_status' => 'active',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'registration_step' => 'completed',
                'registration_completed' => true,
                'approval_status' => 'approved',
            ]);
        }
    }
}
