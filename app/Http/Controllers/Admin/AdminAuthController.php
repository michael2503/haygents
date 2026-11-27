<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->canAccessAdminPortal()) {
            return redirect()->to($this->resolvePortalLandingUrl(Auth::user()));
        }

        $needsInitialSetup = User::where('account_type', 'super-admin')->doesntExist();

        return view('admin.auth.login', [
            'needsInitialSetup' => $needsInitialSetup,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'The provided email or password does not match our staff records.']);
        }

        if ($user->isStaff() && ($user->staff_status ?? 'active') === 'suspended') {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This staff account has been suspended. Ask a Super Admin to restore access.']);
        }

        if (!$user->canAccessAdminPortal()) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This portal is restricted to Super Admins and authorised AGENT staff.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill([
            'last_active_at' => now(),
            'staff_status' => ($user->staff_status === 'invited' || !$user->staff_status) ? 'active' : $user->staff_status,
        ])->saveQuietly();

        AdminAuditLog::record(
            $user,
            'overview',
            'admin.login',
            "{$user->name} signed in to the staff portal.",
            $user,
            ['role' => $user->adminRoleName()],
            $request
        );

        return redirect()->intended($this->resolvePortalLandingUrl($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            AdminAuditLog::record(
                $user,
                'overview',
                'admin.logout',
                "{$user->name} signed out of the staff portal.",
                $user,
                [],
                $request
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }

    public function showSetup(): View
    {
        if (User::where('account_type', 'super-admin')->exists()) {
            abort(404);
        }

        return view('admin.auth.setup');
    }

    public function setup(Request $request): RedirectResponse
    {
        if (User::where('account_type', 'super-admin')->exists()) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'team_area' => ['nullable', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $superAdmin = DB::transaction(function () use ($validated) {
            $role = AdminRole::where('slug', 'super-admin')->first();
            if (!$role) {
                $role = AdminRole::create([
                    'slug' => 'super-admin',
                    'name' => 'Super Admin',
                    'description' => 'Full platform access including staff, roles and settings.',
                    'is_system' => true,
                    'permissions' => AdminRole::buildMatrix([], true),
                ]);
            }

            return User::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'account_type' => 'super-admin',
                'admin_role_id' => $role->id,
                'team_area' => trim($validated['team_area'] ?? 'Operations HQ, Lagos'),
                'staff_status' => 'active',
                'dial_code' => '+234',
                'phone' => trim($validated['phone']),
                'country' => 'Nigeria',
                'state' => 'Lagos',
                'lga' => 'Ikeja',
                'referral_code' => 'ADM-' . strtoupper(Str::random(6)),
                'terms_accepted_at' => now(),
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'registration_step' => 'completed',
                'registration_completed' => true,
                'approval_status' => 'approved',
                'approved_at' => now(),
                'last_active_at' => now(),
            ]);
        });

        Auth::login($superAdmin, true);
        $request->session()->regenerate();

        AdminAuditLog::record(
            $superAdmin,
            'staff_roles',
            'admin.initial_setup',
            "{$superAdmin->name} initialized the Super Admin account.",
            $superAdmin,
            [],
            $request
        );

        return redirect()->route('admin.dashboard')->with('status', 'Super Admin account created and signed in.');
    }

    private function resolvePortalLandingUrl(User $user): string
    {
        if ($user->hasAdminPermission('overview', 'view')) {
            return route('admin.dashboard');
        }
        if ($user->hasAdminPermission('properties', 'view')) {
            return route('admin.properties.index');
        }
        if ($user->hasAdminPermission('requests', 'view')) {
            return route('admin.requests.index');
        }
        if ($user->hasAdminPermission('assignments', 'view')) {
            return route('admin.assignments.index');
        }
        if ($user->hasAdminPermission('users', 'view')) {
            return route('admin.users.index');
        }
        if ($user->hasAdminPermission('kyc', 'view')) {
            return route('admin.kyc.index');
        }
        if ($user->hasAdminPermission('staff_roles', 'view')) {
            return route('admin.staff.index');
        }

        return route('admin.dashboard');
    }
}
