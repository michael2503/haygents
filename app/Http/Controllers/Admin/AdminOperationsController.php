<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Property;
use App\Models\PropertyRequest;
use App\Models\User;
use App\Services\PropertyManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOperationsController extends Controller
{
    public function properties(Request $request): View
    {
        $status = (string) $request->query('status', 'all');

        $counts = [
            'all' => Property::count(),
            'pending' => Property::where('approval_status', 'pending')->count(),
            'approved' => Property::visibleInMarketplace()->count(),
            'rejected' => Property::where('approval_status', 'rejected')->count(),
            'paused' => Property::where('is_paused', true)->count(),
        ];

        $query = Property::with(['owner', 'category', 'accountOfficer'])->latest();

        if ($status === 'pending') {
            $query->where('approval_status', 'pending');
        } elseif ($status === 'approved') {
            $query->visibleInMarketplace();
        } elseif ($status === 'rejected') {
            $query->where('approval_status', 'rejected');
        } elseif ($status === 'paused') {
            $query->where('is_paused', true);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('state', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', "%{$search}%"));
            });
        }

        $properties = $query->paginate(15)->appends($request->query());

        $marketers = User::where('account_type', 'staff')
            ->where('staff_status', '!=', 'suspended')
            ->orderBy('name')
            ->get(['id', 'name', 'staff_role']);

        return view('admin.operations.properties', [
            'status' => $status,
            'counts' => $counts,
            'properties' => $properties,
            'marketers' => $marketers,
        ]);
    }

    public function approveProperty(Request $request, Property $property, PropertyManagementService $propertyService): RedirectResponse
    {
        $officerId = $request->filled('account_officer_id') ? (int) $request->input('account_officer_id') : null;
        $isFeatured = $request->boolean('is_featured');

        $approved = $propertyService->approveProperty($request->user(), $property, $officerId, $isFeatured);

        AdminAuditLog::record(
            $request->user(),
            'properties',
            'property.approved',
            "{$request->user()->name} approved property {$approved->ref_code} ({$approved->title}).",
            $approved,
            [],
            $request
        );

        return back()->with('status', "Property {$approved->ref_code} approved and published.");
    }

    public function rejectProperty(Request $request, Property $property, PropertyManagementService $propertyService): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $rejected = $propertyService->rejectProperty($request->user(), $property, $validated['rejection_reason']);

        AdminAuditLog::record(
            $request->user(),
            'properties',
            'property.rejected',
            "{$request->user()->name} rejected property {$rejected->ref_code}.",
            $rejected,
            ['reason' => $validated['rejection_reason']],
            $request
        );

        return back()->with('status', "Property {$rejected->ref_code} marked as rejected.");
    }

    public function togglePauseProperty(Request $request, Property $property, PropertyManagementService $propertyService): RedirectResponse
    {
        $action = $property->is_paused ? 'unpause' : 'pause';
        $propertyService->performPropertyAction($property->owner ?? $request->user(), $property, $action);

        AdminAuditLog::record(
            $request->user(),
            'properties',
            'property.' . $action,
            "{$request->user()->name} {$action}d property {$property->ref_code}.",
            $property,
            [],
            $request
        );

        return back()->with('status', "Property {$property->ref_code} {$action}d.");
    }

    public function requests(Request $request): View
    {
        $status = (string) $request->query('status', 'all');

        $query = PropertyRequest::with(['property', 'requester', 'accountOfficer'])->latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return view('admin.operations.requests', [
            'status' => $status,
            'requests' => $query->paginate(15)->appends($request->query()),
        ]);
    }

    public function updateRequestStatus(Request $request, PropertyRequest $propertyRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_review,contacted,completed,cancelled'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $propertyRequest->forceFill([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $propertyRequest->admin_notes,
        ])->save();

        AdminAuditLog::record(
            $request->user(),
            'requests',
            'request.updated',
            "{$request->user()->name} updated request {$propertyRequest->reference} to {$validated['status']}.",
            $propertyRequest,
            [],
            $request
        );

        return back()->with('status', "Request {$propertyRequest->reference} updated.");
    }

    public function assignments(): View
    {
        $marketers = User::where('account_type', 'staff')
            ->where('staff_status', '!=', 'suspended')
            ->orderBy('name')
            ->get()
            ->map(function (User $staff) {
                return [
                    'staff' => $staff,
                    'clients_count' => User::where('account_officer_id', $staff->id)->count(),
                    'properties_count' => Property::where('account_officer_id', $staff->id)->count(),
                    'requests_count' => PropertyRequest::where('account_officer_id', $staff->id)->count(),
                ];
            });

        $unassignedUsers = User::whereNotIn('account_type', ['super-admin', 'staff'])
            ->whereNull('account_officer_id')
            ->latest()
            ->take(20)
            ->get();

        $allStaff = User::where('account_type', 'staff')
            ->where('staff_status', '!=', 'suspended')
            ->orderBy('name')
            ->get(['id', 'name', 'staff_role', 'team_area']);

        return view('admin.operations.assignments', [
            'marketers' => $marketers,
            'unassignedUsers' => $unassignedUsers,
            'allStaff' => $allStaff,
        ]);
    }

    public function assignUserOfficer(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'account_officer_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $officer = User::where('id', $validated['account_officer_id'])
            ->where('account_type', 'staff')
            ->firstOrFail();

        $user->forceFill(['account_officer_id' => $officer->id])->save();
        Property::where('user_id', $user->id)->whereNull('account_officer_id')->update(['account_officer_id' => $officer->id]);

        AdminAuditLog::record(
            $request->user(),
            'assignments',
            'assignment.user',
            "{$request->user()->name} assigned {$user->name} to {$officer->name}.",
            $user,
            [],
            $request
        );

        return back()->with('status', "{$user->name} assigned to {$officer->name}.");
    }

    public function auditLog(Request $request): View
    {
        $query = AdminAuditLog::with('actor')->latest();

        if ($area = $request->query('area')) {
            $query->where('area', $area);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('description', 'like', "%{$search}%");
        }

        return view('admin.operations.audit', [
            'logs' => $query->paginate(25)->appends($request->query()),
        ]);
    }

    public function globalSearch(Request $request): RedirectResponse
    {
        $q = trim((string) $request->query('q', ''));
        $user = $request->user();

        if ($q === '') {
            return back();
        }

        if ($user->hasAdminPermission('users', 'view')) {
            return redirect()->route('admin.users.index', ['search' => $q]);
        }
        if ($user->hasAdminPermission('properties', 'view')) {
            return redirect()->route('admin.properties.index', ['search' => $q]);
        }
        if ($user->hasAdminPermission('kyc', 'view')) {
            return redirect()->route('admin.kyc.index', ['search' => $q]);
        }
        if ($user->hasAdminPermission('requests', 'view')) {
            return redirect()->route('admin.requests.index', ['search' => $q]);
        }

        return redirect()->route('admin.dashboard');
    }
}
