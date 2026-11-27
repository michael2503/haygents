@extends('layouts.admin')

@section('title', 'Staff & roles — AGENT Staff Portal')

@section('content')
@php
    $viewer = auth()->user();
    $canManageStaff = $viewer->isSuperAdmin() || $viewer->hasAdminPermission('staff_roles', 'create_edit');
@endphp

<!-- Page Header -->
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3">
    <div class="mb-2 mb-md-0">
        <h1 class="portal-heading font-weight-bold h3 mb-1">Staff &amp; roles</h1>
        <p class="text-muted mb-0">Office and field staff accounts. Only a Super Admin can invite staff or change roles.</p>
    </div>
    <div class="d-flex flex-wrap" style="gap:10px;">
        @if($viewer->hasAdminPermission('staff_roles', 'export'))
            <a href="{{ route('admin.staff.export', request()->query()) }}" class="btn btn-portal-soft">Export</a>
        @endif
        @if($canManageStaff)
            <a href="{{ route('admin.staff.create') }}" class="btn btn-portal-primary">Invite staff</a>
        @endif
    </div>
</div>

<!-- Underlined Tabs -->
<div class="portal-tabs mb-3">
    <a href="{{ route('admin.staff.index', ['tab' => 'staff']) }}" class="portal-tab {{ $tab === 'staff' ? 'active' : '' }}">
        <span>Staff</span>
        <span class="portal-tab-count">{{ $totalStaffCount }}</span>
    </a>
    <a href="{{ route('admin.staff.roles') }}" class="portal-tab">
        <span>Roles and permissions</span>
        <span class="portal-tab-count">{{ $rolesCount }}</span>
    </a>
    <a href="{{ route('admin.staff.index', ['tab' => 'invitations']) }}" class="portal-tab {{ $tab === 'invitations' ? 'active' : '' }}">
        <span>Invitations</span>
        <span class="portal-tab-count">{{ $invitationsCount }}</span>
    </a>
</div>

<!-- Search & Pill Filters -->
<form method="GET" action="{{ route('admin.staff.index') }}" class="mb-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <div class="input-group input-group-sm" style="width:280px;max-width:100%;">
            <div class="input-group-prepend">
                <span class="input-group-text bg-white border-right-0 text-muted" style="border-radius:9999px 0 0 9999px;">
                    <i class="fas fa-search"></i>
                </span>
            </div>
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-control border-left-0"
                   placeholder="Search staff by name or email"
                   style="border-radius:0 9999px 9999px 0;height:34px;">
        </div>

        <select name="role" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
            <option value="">Role: Any</option>
            @foreach($roles as $role)
                <option value="{{ $role->id }}" {{ (string) request('role') === (string) $role->id ? 'selected' : '' }}>
                    Role: {{ $role->name }}
                </option>
            @endforeach
        </select>

        <select name="team" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
            <option value="">Team: Any</option>
            @foreach($teams as $team)
                <option value="{{ $team }}" {{ request('team') === $team ? 'selected' : '' }}>
                    Team: {{ $team }}
                </option>
            @endforeach
        </select>

        <select name="status" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
            <option value="">Status: Any</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Status: Active</option>
            <option value="on_leave" {{ request('status') === 'on_leave' ? 'selected' : '' }}>Status: On leave</option>
            <option value="invited" {{ request('status') === 'invited' ? 'selected' : '' }}>Status: Invited</option>
            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Status: Suspended</option>
        </select>
    </div>
</form>

<!-- Staff Table -->
<div class="portal-card">
    <div class="table-responsive">
        <table class="table portal-table mb-0">
            <thead>
            <tr>
                <th>Name</th>
                <th>Role</th>
                <th>Team or area</th>
                <th>Two-step sign-in</th>
                <th>Last active</th>
                <th>Status</th>
                <th class="text-right"></th>
            </tr>
            </thead>
            <tbody>
            @forelse($staffMembers as $member)
                @php
                    $status = $member->staff_status ?: 'active';
                    $hasCustomAccess = !empty($member->custom_permissions);
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <span class="portal-avatar mr-3">{{ $member->initials() }}</span>
                            <div>
                                <div class="font-weight-bold text-dark">
                                    {{ $member->name }}
                                    @if($hasCustomAccess)
                                        <span class="badge badge-light text-primary ml-1" title="Has explicit per-staff permission overrides">Custom access</span>
                                    @endif
                                </div>
                                <div class="small text-muted">{{ $member->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="text-dark font-weight-medium">
                        {{ $member->adminRoleName() }}
                        @if($member->staff_role)
                            <div class="small text-muted">{{ ucfirst($member->staff_role) }}</div>
                        @endif
                    </td>
                    <td class="text-dark">{{ $member->team_area ?: ($member->state ?: '—') }}</td>
                    <td>
                        @if($member->two_factor_enabled)
                            <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> On</span>
                        @else
                            <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Not set up</span>
                        @endif
                    </td>
                    <td class="text-dark">
                        @if($status === 'invited')
                            Invited {{ $member->created_at?->format('j M') }}
                        @elseif($member->last_active_at)
                            {{ $member->last_active_at->gt(now()->subMinutes(5)) ? 'Now' : $member->last_active_at->diffForHumans() }}
                        @else
                            Recently
                        @endif
                    </td>
                    <td>
                        @if($status === 'active')
                            <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Active</span>
                        @elseif($status === 'on_leave')
                            <span class="portal-badge badge-soft-warning"><i class="far fa-clock"></i> On leave</span>
                        @elseif($status === 'invited')
                            <span class="portal-badge badge-soft-muted"><i class="far fa-envelope"></i> Invited</span>
                        @else
                            <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Suspended</span>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($canManageStaff && (!$member->isSuperAdmin() || $viewer->isSuperAdmin()))
                            @if($status === 'invited')
                                <form method="POST" action="{{ route('admin.staff.resend-invite', $member) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-link btn-sm p-0 font-weight-semibold mr-2" style="color:#2046E5;">Resend</button>
                                </form>
                            @endif
                            <a href="{{ route('admin.staff.edit', $member) }}" class="font-weight-semibold small" style="color:#2046E5;">Edit</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">No staff members match the selected filters.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between px-4 py-3 border-top">
        <div class="small text-muted mb-2 mb-sm-0">
            @if($staffMembers->total() > 0)
                Showing {{ $staffMembers->firstItem() }} to {{ $staffMembers->lastItem() }} of {{ $staffMembers->total() }}
            @else
                Showing 0 results
            @endif
        </div>
        <div>
            {{ $staffMembers->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
