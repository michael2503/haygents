<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Property;
use App\Models\User;
use App\Models\UserInternalNote;
use App\Services\UserNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUsersController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'all');

        $counts = [
            'all' => $this->baseUsersQuery()->count(),
            'customers' => $this->baseUsersQuery()->where('account_type', 'customer')->count(),
            'owners' => $this->baseUsersQuery()->where('account_type', 'property-owner')->count(),
            'agents' => $this->baseUsersQuery()->where('account_type', 'agent')->count(),
            'companies' => $this->baseUsersQuery()->where('account_type', 'company')->count(),
            'lawyers' => $this->filterByProfessionTab($this->baseUsersQuery(), 'lawyer')->count(),
            'surveyors' => $this->filterByProfessionTab($this->baseUsersQuery(), 'surveyor')->count(),
            'valuers' => $this->filterByProfessionTab($this->baseUsersQuery(), 'valuer')->count(),
        ];

        $query = $this->filteredUsersQuery($request, $tab)
            ->with(['kycVerification', 'accountOfficer', 'professionalProfile', 'company', 'agent'])
            ->latest('created_at');

        $users = $query->paginate(15)->appends($request->query());

        $marketers = User::where('account_type', 'staff')
            ->where('staff_status', '!=', 'suspended')
            ->orderBy('name')
            ->get(['id', 'name', 'staff_role']);

        $states = $this->baseUsersQuery()
            ->whereNotNull('state')
            ->where('state', '!=', '')
            ->distinct()
            ->orderBy('state')
            ->pluck('state');

        return view('admin.users.index', [
            'tab' => $tab,
            'counts' => $counts,
            'users' => $users,
            'marketers' => $marketers,
            'states' => $states,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $tab = (string) $request->query('tab', 'all');
        $users = $this->filteredUsersQuery($request, $tab)
            ->with(['kycVerification', 'accountOfficer'])
            ->latest('created_at')
            ->limit(2000)
            ->get();

        AdminAuditLog::record(
            $request->user(),
            'users',
            'users.export',
            "{$request->user()->name} exported {$users->count()} user records.",
            null,
            ['tab' => $tab],
            $request
        );

        return response()->streamDownload(function () use ($users) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['User ID', 'Full Name', 'Email', 'Phone', 'Account Type', 'KYC Status', 'Marketer', 'Area', 'Joined', 'Status']);

            foreach ($users as $user) {
                $kycStatus = $user->kycVerification?->identity_status ?? 'not_started';
                $area = trim(($user->lga ?: '') . ', ' . ($user->state ?: ''), ', ');
                fputcsv($out, [
                    'USR-' . $user->id,
                    $this->safeCsvCell($user->name),
                    $this->safeCsvCell($user->email),
                    $this->safeCsvCell(trim(($user->dial_code ?? '') . ' ' . ($user->phone ?? ''))),
                    ucfirst(str_replace('-', ' ', $user->account_type)),
                    ucfirst(str_replace('_', ' ', $kycStatus)),
                    $this->safeCsvCell($user->accountOfficer?->name ?? 'Not assigned'),
                    $this->safeCsvCell($area ?: '—'),
                    $user->created_at?->format('j M Y') ?? '—',
                    ucfirst($user->approval_status ?? 'pending'),
                ]);
            }
            fclose($out);
        }, 'agent-users-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function show(Request $request, User $user): View|RedirectResponse
    {
        if ($user->isStaff() || $user->isSuperAdmin()) {
            return redirect()->route('admin.staff.edit', $user);
        }

        $user->load([
            'accountOfficer',
            'referrer',
            'kycVerification.reviewer',
            'professionalProfile.services',
            'documents',
            'agent',
            'company',
            'professional',
            'properties.accountOfficer',
            'propertyRequests.property',
            'referrals',
            'referralCommissionsEarned.referredUser',
            'bankAccount',
            'internalNotes.author',
        ]);

        $subTab = (string) $request->query('section', 'profile');
        $allowedTabs = ['profile', 'kyc', 'properties', 'requests', 'transactions', 'referrals', 'activity'];
        if (!in_array($subTab, $allowedTabs, true)) {
            $subTab = 'profile';
        }

        $auditLogs = AdminAuditLog::with('actor')
            ->where(function ($q) use ($user) {
                $q->where('subject_type', 'User')->where('subject_id', $user->id);
            })
            ->latest()
            ->take(25)
            ->get();

        $marketers = User::where('account_type', 'staff')
            ->where('staff_status', '!=', 'suspended')
            ->orderBy('name')
            ->get(['id', 'name', 'staff_role', 'team_area']);

        return view('admin.users.show', [
            'userRecord' => $user,
            'subTab' => $subTab,
            'auditLogs' => $auditLogs,
            'marketers' => $marketers,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isStaff() || $user->isSuperAdmin()) {
            abort(403, 'Staff accounts must be managed under Staff & roles.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'dial_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'lga' => ['nullable', 'string', 'max:100'],
        ]);

        $user->forceFill([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'dial_code' => trim($validated['dial_code'] ?? $user->dial_code ?? '+234'),
            'phone' => trim($validated['phone'] ?? $user->phone ?? ''),
            'country' => trim($validated['country'] ?? $user->country ?? 'Nigeria'),
            'state' => trim($validated['state'] ?? ''),
            'lga' => trim($validated['lga'] ?? ''),
        ])->save();

        AdminAuditLog::record(
            $request->user(),
            'users',
            'user.updated',
            "{$request->user()->name} updated profile details for {$user->name}.",
            $user,
            [],
            $request
        );

        return redirect()->route('admin.users.show', $user)->with('status', 'User profile details updated.');
    }

    public function reassignMarketer(Request $request, User $user, UserNotificationService $notifications): RedirectResponse
    {
        if ($user->isStaff() || $user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'account_officer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $officer = null;
        if (!empty($validated['account_officer_id'])) {
            $officer = User::where('id', $validated['account_officer_id'])
                ->where('account_type', 'staff')
                ->where('staff_status', '!=', 'suspended')
                ->first();

            if (!$officer) {
                return back()->withErrors(['account_officer_id' => 'Selected staff member is not active.']);
            }
        }

        $user->forceFill(['account_officer_id' => $officer?->id])->save();
        if ($officer) {
            Property::where('user_id', $user->id)
                ->whereNull('account_officer_id')
                ->update(['account_officer_id' => $officer->id]);

            $notifications->notify(
                $user,
                'account_officer_assigned',
                'Account Officer Updated',
                "{$officer->name} has been assigned as your AGENT account officer.",
                ['account_officer_id' => $officer->id]
            );
        }

        AdminAuditLog::record(
            $request->user(),
            'assignments',
            'user.reassigned_marketer',
            $officer
                ? "{$request->user()->name} assigned {$officer->name} as account officer for {$user->name}."
                : "{$request->user()->name} cleared the assigned marketer for {$user->name}.",
            $user,
            ['account_officer_id' => $officer?->id],
            $request
        );

        return back()->with('status', $officer ? "Assigned to {$officer->name}." : 'Account officer unassigned.');
    }

    public function toggleSuspend(Request $request, User $user, UserNotificationService $notifications): RedirectResponse
    {
        if ($user->isStaff() || $user->isSuperAdmin()) {
            abort(403);
        }

        $currentlySuspended = $user->approval_status === 'suspended';

        if ($currentlySuspended) {
            $restoredStatus = $user->requiresAdminApproval()
                ? (($user->kycVerification?->identity_status === 'verified') ? 'approved' : 'pending')
                : 'approved';

            $user->forceFill([
                'approval_status' => $restoredStatus,
                'rejection_reason' => null,
            ])->save();

            $notifications->notify(
                $user,
                'account_reactivated',
                'Account Reactivated',
                'Your AGENT account has been restored and is active again.',
                ['status' => $restoredStatus]
            );

            AdminAuditLog::record(
                $request->user(),
                'users',
                'user.reactivated',
                "{$request->user()->name} reactivated {$user->name}'s account.",
                $user,
                [],
                $request
            );

            return back()->with('status', "{$user->name}'s account has been reactivated.");
        }

        $reason = trim((string) $request->input('reason', 'Suspended by portal administrator.'));

        $user->forceFill([
            'approval_status' => 'suspended',
            'rejection_reason' => $reason,
        ])->save();

        // Revoke active mobile API sessions on suspension
        $user->apiTokens()->delete();

        $notifications->notify(
            $user,
            'account_suspended',
            'Account Suspended',
            "Your AGENT account has been temporarily suspended. Reason: {$reason}",
            ['reason' => $reason]
        );

        AdminAuditLog::record(
            $request->user(),
            'users',
            'user.suspended',
            "{$request->user()->name} suspended {$user->name}'s account.",
            $user,
            ['reason' => $reason],
            $request
        );

        return back()->with('status', "{$user->name}'s account has been suspended.");
    }

    public function resetTwoFactor(Request $request, User $user, UserNotificationService $notifications): RedirectResponse
    {
        if ($user->isStaff() || $user->isSuperAdmin()) {
            abort(403);
        }

        $user->forceFill([
            'two_factor_enabled' => false,
            'two_factor_enabled_at' => null,
        ])->save();

        $notifications->notify(
            $user,
            'two_factor_reset',
            'Two-Step Sign-In Reset',
            'An administrator has reset your two-step sign-in setting. You can re-enable it anytime in Account Security.',
            []
        );

        AdminAuditLog::record(
            $request->user(),
            'users',
            'user.reset_2fa',
            "{$request->user()->name} reset two-factor authentication for {$user->name}.",
            $user,
            [],
            $request
        );

        return back()->with('status', "Two-factor authentication has been reset for {$user->name}.");
    }

    public function storeNote(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);

        UserInternalNote::create([
            'user_id' => $user->id,
            'author_id' => $request->user()->id,
            'note' => trim($validated['note']),
        ]);

        AdminAuditLog::record(
            $request->user(),
            'users',
            'user.note_added',
            "{$request->user()->name} added an internal note on {$user->name}.",
            $user,
            [],
            $request
        );

        return back()->with('status', 'Internal note saved.');
    }

    private function baseUsersQuery(): Builder
    {
        return User::query()->whereNotIn('account_type', ['super-admin', 'staff']);
    }

    private function filteredUsersQuery(Request $request, string $tab): Builder
    {
        $query = $this->baseUsersQuery();

        if ($tab === 'customers') {
            $query->where('account_type', 'customer');
        } elseif ($tab === 'owners') {
            $query->where('account_type', 'property-owner');
        } elseif ($tab === 'agents') {
            $query->where('account_type', 'agent');
        } elseif ($tab === 'companies') {
            $query->where('account_type', 'company');
        } elseif (in_array($tab, ['lawyers', 'surveyors', 'valuers'], true)) {
            $singular = rtrim($tab, 's');
            $query = $this->filterByProfessionTab($query, $singular);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $numericId = null;
            if (preg_match('/^USR-(\d+)$/i', $search, $m)) {
                $numericId = (int) $m[1];
            }
            $query->where(function ($q) use ($search, $numericId) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
                if ($numericId !== null) {
                    $q->orWhere('id', $numericId);
                }
            });
        }

        if ($kyc = $request->query('kyc')) {
            if ($kyc === 'not_started') {
                $query->whereDoesntHave('kycVerification');
            } elseif ($kyc === 'verified') {
                $query->where('approval_status', 'approved')
                    ->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'verified'));
            } elseif ($kyc === 'resubmission_needed') {
                $query->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'resubmission_needed'));
            } elseif ($kyc === 'in_review') {
                $query->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'submitted'));
            }
        }

        if ($marketer = $request->query('marketer')) {
            if ($marketer === 'unassigned') {
                $query->whereNull('account_officer_id');
            } else {
                $query->where('account_officer_id', (int) $marketer);
            }
        }

        if ($state = $request->query('state')) {
            $query->where('state', $state);
        }

        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->where('approval_status', '!=', 'suspended');
            } else {
                $query->where('approval_status', $status);
            }
        }

        $joined = (string) $request->query('joined', 'all');
        if (in_array($joined, ['7', '30', '90'], true)) {
            $query->where('created_at', '>=', now()->subDays((int) $joined));
        }

        return $query;
    }

    private function filterByProfessionTab(Builder $query, string $profession): Builder
    {
        return $query->where(function ($q) use ($profession) {
            $q->where('account_type', $profession)
                ->orWhere(function ($sub) use ($profession) {
                    $sub->where('account_type', 'professional')
                        ->whereHas('professionalProfile', fn ($p) => $p->where('profession_type', $profession));
                });
        });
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
