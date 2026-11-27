<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use App\Services\UserNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStaffController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'staff');
        if (!in_array($tab, ['staff', 'invitations'], true)) {
            $tab = 'staff';
        }

        $totalStaffCount = $this->baseStaffQuery()->count();
        $invitationsCount = $this->baseStaffQuery()->where('staff_status', 'invited')->count();
        $rolesCount = AdminRole::count();

        $query = $this->filteredStaffQuery($request, $tab)
            ->with('adminRole')
            ->orderByRaw("CASE WHEN account_type = 'super-admin' THEN 0 ELSE 1 END")
            ->orderBy('name');

        $staffMembers = $query->paginate(15)->appends($request->query());

        $roles = AdminRole::orderBy('id')->get();
        $teams = $this->baseStaffQuery()
            ->whereNotNull('team_area')
            ->where('team_area', '!=', '')
            ->distinct()
            ->orderBy('team_area')
            ->pluck('team_area');

        return view('admin.staff.index', [
            'tab' => $tab,
            'totalStaffCount' => $totalStaffCount,
            'invitationsCount' => $invitationsCount,
            'rolesCount' => $rolesCount,
            'staffMembers' => $staffMembers,
            'roles' => $roles,
            'teams' => $teams,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $tab = (string) $request->query('tab', 'staff');
        $staff = $this->filteredStaffQuery($request, $tab)->with('adminRole')->orderBy('name')->get();

        AdminAuditLog::record(
            $request->user(),
            'staff_roles',
            'staff.export',
            "{$request->user()->name} exported {$staff->count()} staff accounts.",
            null,
            [],
            $request
        );

        return response()->streamDownload(function () use ($staff) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Role', 'Staff Discipline', 'Team / Area', 'Two-Step Sign-In', 'Last Active', 'Status']);

            foreach ($staff as $member) {
                fputcsv($out, [
                    $this->safeCsvCell($member->name),
                    $this->safeCsvCell($member->email),
                    $this->safeCsvCell($member->adminRoleName()),
                    ucfirst((string) ($member->staff_role ?: '—')),
                    $this->safeCsvCell($member->team_area ?: '—'),
                    $member->two_factor_enabled ? 'On' : 'Not set up',
                    $member->last_active_at?->diffForHumans() ?? 'Invited',
                    ucfirst(str_replace('_', ' ', (string) ($member->staff_status ?: 'active'))),
                ]);
            }
            fclose($out);
        }, 'agent-staff-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function create(Request $request): View
    {
        $roles = AdminRole::query()
            ->when(!$request->user()->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', 'super-admin'))
            ->orderBy('id')
            ->get();

        return view('admin.staff.create', [
            'roles' => $roles,
            'areas' => AdminRole::PERMISSION_AREAS,
            'actions' => AdminRole::ACTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$request->user()->isSuperAdmin() && !$request->user()->hasAdminPermission('staff_roles', 'create_edit')) {
            abort(403, 'Only Super Admin or authorised staff managers can onboard staff.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'dial_code' => ['required', 'string', 'max:10'],
            'phone' => ['required', 'string', 'max:30'],
            'admin_role_id' => ['required', 'integer', 'exists:admin_roles,id'],
            'staff_role' => ['required', Rule::in(User::STAFF_ROLES)],
            'team_area' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:100'],
            'lga' => ['nullable', 'string', 'max:100'],
            'staff_status' => ['required', 'in:active,invited'],
            'two_factor_enabled' => ['nullable', 'boolean'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'overrides' => ['nullable', 'array'],
        ]);

        $selectedRole = AdminRole::findOrFail($validated['admin_role_id']);
        $accountType = 'staff';
        if ($selectedRole->slug === 'super-admin') {
            if (!$request->user()->isSuperAdmin()) {
                abort(403, 'Only a Super Admin can create another Super Admin account.');
            }
            $accountType = 'super-admin';
        }

        $customPermissions = $this->parseCustomPermissionsInput($request->input('overrides', []));

        $staff = DB::transaction(function () use ($request, $validated, $selectedRole, $accountType, $customPermissions) {
            return User::create([
                'name' => trim($validated['full_name']),
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'account_type' => $accountType,
                'staff_role' => $validated['staff_role'],
                'admin_role_id' => $selectedRole->id,
                'team_area' => trim($validated['team_area']),
                'staff_status' => $validated['staff_status'],
                'custom_permissions' => $customPermissions ?: null,
                'dial_code' => trim($validated['dial_code']),
                'phone' => trim($validated['phone']),
                'country' => 'Nigeria',
                'state' => trim($validated['state']),
                'lga' => trim($validated['lga'] ?? 'Ikeja'),
                'referral_code' => $this->generateStaffReferralCode($validated['staff_role']),
                'two_factor_enabled' => $request->boolean('two_factor_enabled'),
                'two_factor_enabled_at' => $request->boolean('two_factor_enabled') ? now() : null,
                'terms_accepted_at' => now(),
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'registration_step' => 'completed',
                'registration_completed' => true,
                'approval_status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        });

        AdminAuditLog::record(
            $request->user(),
            'staff_roles',
            'staff.created',
            "{$request->user()->name} onboarded staff member {$staff->name} ({$selectedRole->name}).",
            $staff,
            ['role' => $selectedRole->slug, 'staff_role' => $staff->staff_role],
            $request
        );

        return redirect()->route('admin.staff.index')->with('status', "{$staff->name} has been added to staff.");
    }

    public function edit(Request $request, User $staff): View
    {
        if (!$staff->isStaff() && !$staff->isSuperAdmin()) {
            abort(404);
        }

        if ($staff->isSuperAdmin() && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can edit a Super Admin account.');
        }

        $roles = AdminRole::query()
            ->when(!$request->user()->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', 'super-admin'))
            ->orderBy('id')
            ->get();

        return view('admin.staff.edit', [
            'staffMember' => $staff->load('adminRole'),
            'roles' => $roles,
            'areas' => AdminRole::PERMISSION_AREAS,
            'actions' => AdminRole::ACTIONS,
        ]);
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        if (!$staff->isStaff() && !$staff->isSuperAdmin()) {
            abort(404);
        }

        if ($staff->isSuperAdmin() && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can modify a Super Admin account.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($staff->id)],
            'dial_code' => ['required', 'string', 'max:10'],
            'phone' => ['required', 'string', 'max:30'],
            'admin_role_id' => ['required', 'integer', 'exists:admin_roles,id'],
            'staff_role' => ['required', Rule::in(User::STAFF_ROLES)],
            'team_area' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:100'],
            'lga' => ['nullable', 'string', 'max:100'],
            'staff_status' => ['required', 'in:active,on_leave,invited,suspended'],
            'two_factor_enabled' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'overrides' => ['nullable', 'array'],
        ]);

        $selectedRole = AdminRole::findOrFail($validated['admin_role_id']);
        if ($selectedRole->slug === 'super-admin' && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }

        // Prevent the currently logged-in Super Admin from accidentally suspending themselves
        if ($staff->id === $request->user()->id && $validated['staff_status'] === 'suspended') {
            return back()->withErrors(['staff_status' => 'You cannot suspend your own signed-in account.']);
        }

        $customPermissions = $staff->isSuperAdmin()
            ? null
            : $this->parseCustomPermissionsInput($request->input('overrides', []));

        $update = [
            'name' => trim($validated['full_name']),
            'email' => strtolower(trim($validated['email'])),
            'dial_code' => trim($validated['dial_code']),
            'phone' => trim($validated['phone']),
            'admin_role_id' => $selectedRole->id,
            'staff_role' => $validated['staff_role'],
            'team_area' => trim($validated['team_area']),
            'state' => trim($validated['state']),
            'lga' => trim($validated['lga'] ?? ''),
            'staff_status' => $validated['staff_status'],
            'two_factor_enabled' => $request->boolean('two_factor_enabled'),
            'two_factor_enabled_at' => $request->boolean('two_factor_enabled') ? ($staff->two_factor_enabled_at ?? now()) : null,
            'custom_permissions' => $customPermissions ?: null,
        ];

        if ($request->user()->isSuperAdmin()) {
            $update['account_type'] = $selectedRole->slug === 'super-admin' ? 'super-admin' : 'staff';
        }

        if (!empty($validated['password'])) {
            $update['password'] = $validated['password'];
        }

        $staff->forceFill($update)->save();

        if ($validated['staff_status'] === 'suspended') {
            $staff->apiTokens()->delete();
        }

        AdminAuditLog::record(
            $request->user(),
            'staff_roles',
            'staff.updated',
            "{$request->user()->name} updated staff profile & permissions for {$staff->name}.",
            $staff,
            ['role' => $selectedRole->slug, 'status' => $validated['staff_status']],
            $request
        );

        return redirect()->route('admin.staff.edit', $staff)->with('status', 'Staff member updated.');
    }

    public function resendInvite(Request $request, User $staff, UserNotificationService $notifications): RedirectResponse
    {
        if (!$staff->isStaff()) {
            abort(404);
        }

        $staff->touch();

        $notifications->notify(
            $staff,
            'staff_invite_resent',
            'Staff Portal Invitation',
            'Your AGENT staff portal invitation has been resent. Sign in with your work email to get started.',
            []
        );

        AdminAuditLog::record(
            $request->user(),
            'staff_roles',
            'staff.invite_resent',
            "{$request->user()->name} resent the staff portal invitation to {$staff->name}.",
            $staff,
            [],
            $request
        );

        return back()->with('status', "Invitation resent to {$staff->email}.");
    }

    public function roles(Request $request): View
    {
        $roles = AdminRole::withCount('users')->orderBy('id')->get();
        $selectedId = (int) $request->query('role', 0);

        $selectedRole = $selectedId > 0
            ? $roles->firstWhere('id', $selectedId)
            : ($roles->firstWhere('slug', 'operations-admin') ?? $roles->first());

        $totalStaffCount = $this->baseStaffQuery()->count();
        $invitationsCount = $this->baseStaffQuery()->where('staff_status', 'invited')->count();

        return view('admin.staff.roles', [
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'areas' => AdminRole::PERMISSION_AREAS,
            'actions' => AdminRole::ACTIONS,
            'totalStaffCount' => $totalStaffCount,
            'invitationsCount' => $invitationsCount,
        ]);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can create new roles.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:admin_roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = Str::slug($validated['name']);
        if (AdminRole::where('slug', $slug)->exists()) {
            $slug .= '-' . strtolower(Str::random(4));
        }

        $role = AdminRole::create([
            'slug' => $slug,
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? 'Custom portal staff role.')),
            'is_system' => false,
            'permissions' => AdminRole::buildMatrix([
                'overview' => ['view' => true],
            ]),
        ]);

        AdminAuditLog::record(
            $request->user(),
            'staff_roles',
            'role.created',
            "{$request->user()->name} created role \"{$role->name}\".",
            $role,
            [],
            $request
        );

        return redirect()->route('admin.staff.roles', ['role' => $role->id])->with('status', "Role \"{$role->name}\" created.");
    }

    public function updateRolePermissions(Request $request, AdminRole $role): RedirectResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can modify role permissions.');
        }

        if ($role->slug === 'super-admin') {
            return redirect()->route('admin.staff.roles', ['role' => $role->id])
                ->with('status', 'Super Admin always retains full permissions across all areas.');
        }

        $submitted = $request->input('permissions', []);
        $matrix = AdminRole::buildMatrix(is_array($submitted) ? $submitted : []);

        $role->forceFill(['permissions' => $matrix])->save();

        AdminAuditLog::record(
            $request->user(),
            'staff_roles',
            'role.permissions_updated',
            "{$request->user()->name} updated permissions for the {$role->name} role.",
            $role,
            ['users_view' => $matrix['users']['view'] ?? false, 'kyc_view' => $matrix['kyc']['view'] ?? false],
            $request
        );

        return redirect()->route('admin.staff.roles', ['role' => $role->id])
            ->with('status', "Permissions updated for {$role->name}.");
    }

    private function baseStaffQuery(): Builder
    {
        return User::query()->whereIn('account_type', ['super-admin', 'staff']);
    }

    private function filteredStaffQuery(Request $request, string $tab): Builder
    {
        $query = $this->baseStaffQuery();

        if ($tab === 'invitations') {
            $query->where('staff_status', 'invited');
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleId = $request->query('role')) {
            $query->where('admin_role_id', (int) $roleId);
        }

        if ($team = $request->query('team')) {
            $query->where('team_area', $team);
        }

        if ($status = $request->query('status')) {
            $query->where('staff_status', $status);
        }

        return $query;
    }

    private function parseCustomPermissionsInput(array $overrides): array
    {
        $parsed = [];

        foreach (AdminRole::PERMISSION_AREAS as $area => $meta) {
            foreach ($meta['actions'] as $action) {
                $val = $overrides[$area][$action] ?? 'inherit';
                if ($val === 'allow') {
                    $parsed[$area][$action] = true;
                } elseif ($val === 'deny') {
                    $parsed[$area][$action] = false;
                }
            }
        }

        return $parsed;
    }

    private function generateStaffReferralCode(string $staffRole): string
    {
        $prefix = 'STF-' . strtoupper(substr($staffRole, 0, 2));
        do {
            $candidate = $prefix . '-' . strtoupper(Str::random(6));
        } while (User::where('referral_code', $candidate)->exists());

        return $candidate;
    }

    private function safeCsvCell(?string $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $text;
        }

        return $text;
    }
}
