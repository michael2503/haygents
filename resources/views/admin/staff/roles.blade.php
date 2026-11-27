@extends('layouts.admin')

@section('title', 'Roles & Permissions — AGENT Staff Portal')

@section('content')
@php
    $viewer = auth()->user();
    $canModifyRoles = $viewer->isSuperAdmin();
@endphp

<!-- Page Header -->
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3">
    <div class="mb-2 mb-md-0">
        <h1 class="portal-heading font-weight-bold h3 mb-1">Staff &amp; roles</h1>
        <p class="text-muted mb-0">Choose what each role can see and do. Changes apply the next time staff sign in.</p>
    </div>
    @if($canModifyRoles)
        <button type="button" class="btn btn-portal-outline" data-toggle="modal" data-target="#addRoleModal">
            Add role
        </button>
    @endif
</div>

<!-- Underlined Tabs -->
<div class="portal-tabs mb-4">
    <a href="{{ route('admin.staff.index', ['tab' => 'staff']) }}" class="portal-tab">
        <span>Staff</span>
        <span class="portal-tab-count">{{ $totalStaffCount }}</span>
    </a>
    <a href="{{ route('admin.staff.roles') }}" class="portal-tab active">
        <span>Roles and permissions</span>
        <span class="portal-tab-count">{{ $roles->count() }}</span>
    </a>
    <a href="{{ route('admin.staff.index', ['tab' => 'invitations']) }}" class="portal-tab">
        <span>Invitations</span>
        <span class="portal-tab-count">{{ $invitationsCount }}</span>
    </a>
</div>

<div class="row">
    <!-- Left Roles Selector Card -->
    <div class="col-lg-3 mb-4">
        <div class="portal-card p-3">
            <h2 class="portal-heading font-weight-bold h6 mb-3 px-2">Roles</h2>
            @foreach($roles as $role)
                @php $active = $selectedRole && $selectedRole->id === $role->id; @endphp
                <a href="{{ route('admin.staff.roles', ['role' => $role->id]) }}"
                   class="role-selector-item {{ $active ? 'active' : '' }}">
                    <span>{{ $role->name }}</span>
                    <span class="small {{ $active ? 'text-primary' : 'text-muted' }}">{{ $role->users_count }} {{ $role->users_count === 1 ? 'person' : 'people' }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Right Permission Matrix Card -->
    <div class="col-lg-9">
        @if($selectedRole)
            <form method="POST" action="{{ route('admin.staff.roles.update', $selectedRole) }}" class="portal-card p-4">
                @csrf
                @method('PUT')

                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4">
                    <div class="mb-2 mb-sm-0">
                        <h2 class="portal-heading font-weight-bold h5 mb-1">{{ $selectedRole->name }}</h2>
                        <p class="small text-muted mb-0">
                            {{ $selectedRole->users_count }} {{ $selectedRole->users_count === 1 ? 'person' : 'people' }}
                            &middot; {{ $selectedRole->description ?: 'Portal staff role.' }}
                        </p>
                    </div>
                    @if($canModifyRoles && $selectedRole->slug !== 'super-admin')
                        <button type="submit" class="btn btn-portal-primary">Save changes</button>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table portal-table mb-3">
                        <thead>
                        <tr>
                            <th>Area</th>
                            @foreach($actions as $actionKey => $actionLabel)
                                <th class="text-center">{{ strtoupper($actionLabel) }}</th>
                            @endforeach
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($areas as $areaKey => $areaMeta)
                            <tr>
                                <td class="font-weight-medium text-dark">
                                    {{ $areaMeta['label'] }}
                                    @if(in_array($areaKey, ['users', 'kyc'], true))
                                        <span class="badge badge-light text-muted ml-1" style="font-size:0.68rem;">Restricted by default</span>
                                    @endif
                                </td>
                                @foreach($actions as $actionKey => $actionLabel)
                                    <td class="text-center">
                                        @if(in_array($actionKey, $areaMeta['actions'], true))
                                            @php
                                                $checked = $selectedRole->hasPermission($areaKey, $actionKey);
                                                $disabled = !$canModifyRoles || $selectedRole->slug === 'super-admin';
                                                $inputId = "perm_{$areaKey}_{$actionKey}";
                                            @endphp
                                            <div class="custom-control custom-checkbox d-inline-block">
                                                <input
                                                    type="checkbox"
                                                    class="custom-control-input"
                                                    id="{{ $inputId }}"
                                                    name="permissions[{{ $areaKey }}][{{ $actionKey }}]"
                                                    value="1"
                                                    {{ $checked ? 'checked' : '' }}
                                                    {{ $disabled ? 'disabled' : '' }}
                                                >
                                                <label class="custom-control-label" for="{{ $inputId }}"></label>
                                            </div>
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 small d-flex align-items-center" style="background:#EEF2FF;border-radius:10px;color:#1E3A8A;">
                    <i class="fas fa-info-circle mr-2"></i>
                    <span>
                        Users &amp; organisations and KYC &amp; verification remain hidden from staff roles unless a Super Admin explicitly enables them here or on an individual staff member's Edit page. A dash means the action does not exist for that area.
                    </span>
                </div>
            </form>
        @endif
    </div>
</div>

@if($canModifyRoles)
<!-- Add Role Modal -->
<div class="modal fade" id="addRoleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('admin.staff.roles.store') }}" class="modal-content border-0 shadow" style="border-radius:14px;">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title portal-heading font-weight-bold">Add staff role</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Role name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Senior Compliance Officer" required>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Description</label>
                    <textarea name="description" rows="2" class="form-control" placeholder="Short summary of what this role handles."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-portal-soft" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-portal-primary">Create role</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
