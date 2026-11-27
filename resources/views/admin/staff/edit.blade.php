@extends('layouts.admin')

@section('title', 'Edit Staff: ' . $staffMember->name . ' — AGENT Staff Portal')

@section('content')
@php
    $custom = $staffMember->custom_permissions ?? [];
@endphp

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3">
    <div class="mb-2 mb-md-0">
        <div class="small text-muted mb-1">
            <a href="{{ route('admin.staff.index') }}" class="text-muted">Staff &amp; roles</a>
            <span class="mx-1">/</span>
            <span>{{ $staffMember->name }}</span>
        </div>
        <div class="d-flex align-items-center">
            <span class="portal-avatar mr-3">{{ $staffMember->initials() }}</span>
            <div>
                <h1 class="portal-heading font-weight-bold h4 mb-0">{{ $staffMember->name }}</h1>
                <div class="small text-muted">{{ $staffMember->email }} &middot; Referral code: <strong>{{ $staffMember->referral_code }}</strong></div>
            </div>
        </div>
    </div>

    @if($staffMember->staff_status === 'invited')
        <form method="POST" action="{{ route('admin.staff.resend-invite', $staffMember) }}">
            @csrf
            <button type="submit" class="btn btn-portal-outline">Resend invitation</button>
        </form>
    @endif
</div>

<form method="POST" action="{{ route('admin.staff.update', $staffMember) }}">
    @csrf
    @method('PUT')

    <div class="row">
        <!-- Left Profile & Role Settings -->
        <div class="col-lg-6 mb-4">
            <div class="portal-card p-4 mb-4">
                <h2 class="portal-heading font-weight-bold h6 mb-3">Staff details &amp; role</h2>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Full name</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $staffMember->name) }}" class="form-control" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Work email</label>
                        <input type="email" name="email" value="{{ old('email', $staffMember->email) }}" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Dial code</label>
                        <input type="text" name="dial_code" value="{{ old('dial_code', $staffMember->dial_code ?: '+234') }}" class="form-control" required>
                    </div>
                    <div class="form-group col-md-5">
                        <label class="small font-weight-bold">Phone number</label>
                        <input type="text" name="phone" value="{{ old('phone', $staffMember->phone) }}" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Staff discipline</label>
                        <select name="staff_role" class="form-control" required>
                            @foreach(['marketer' => 'Marketer', 'valuer' => 'Valuer', 'lawyer' => 'Lawyer', 'surveyor' => 'Surveyor'] as $val => $lbl)
                                <option value="{{ $val }}" {{ old('staff_role', $staffMember->staff_role) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Assigned role</label>
                        <select name="admin_role_id" class="form-control" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ (string) old('admin_role_id', $staffMember->admin_role_id) === (string) $role->id ? 'selected' : '' }}>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Team or area</label>
                        <input type="text" name="team_area" value="{{ old('team_area', $staffMember->team_area) }}" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">State</label>
                        <input type="text" name="state" value="{{ old('state', $staffMember->state ?: 'Lagos') }}" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">LGA / City</label>
                        <input type="text" name="lga" value="{{ old('lga', $staffMember->lga) }}" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Status</label>
                        <select name="staff_status" class="form-control" required>
                            <option value="active" {{ old('staff_status', $staffMember->staff_status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="on_leave" {{ old('staff_status', $staffMember->staff_status) === 'on_leave' ? 'selected' : '' }}>On leave</option>
                            <option value="invited" {{ old('staff_status', $staffMember->staff_status) === 'invited' ? 'selected' : '' }}>Invited</option>
                            <option value="suspended" {{ old('staff_status', $staffMember->staff_status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>
                </div>

                <hr>
                <h2 class="portal-heading font-weight-bold h6 mb-2">Security &amp; password reset</h2>
                <p class="small text-muted mb-3">Leave password blank to keep the staff member's existing password.</p>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">New password (optional)</label>
                        <input type="password" name="password" class="form-control" minlength="8">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Confirm new password</label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8">
                    </div>
                </div>

                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="twoFactorEdit" name="two_factor_enabled" value="1"
                           {{ old('two_factor_enabled', $staffMember->two_factor_enabled) ? 'checked' : '' }}>
                    <label class="custom-control-label small font-weight-medium" for="twoFactorEdit">Require two-step email verification</label>
                </div>
            </div>

            <div class="d-flex justify-content-end" style="gap:10px;">
                <a href="{{ route('admin.staff.index') }}" class="btn btn-portal-soft">Back to staff list</a>
                <button type="submit" class="btn btn-portal-primary">Save staff updates</button>
            </div>
        </div>

        <!-- Right Per-Staff Permission Overrides -->
        <div class="col-lg-6 mb-4">
            <div class="portal-card p-4">
                <h2 class="portal-heading font-weight-bold h6 mb-1">Individual permission overrides</h2>
                <p class="small text-muted mb-3">
                    Explicitly allow or deny portal sections for <strong>{{ $staffMember->name }}</strong>. By default, staff cannot open Users or KYC pages unless allowed by Super Admin here or on their Role.
                </p>

                @if($staffMember->isSuperAdmin())
                    <div class="alert alert-info border-0 small mb-0" style="border-radius:10px;">
                        Super Admin accounts always have unrestricted access to every portal section and action.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                            <tr class="text-muted small">
                                <th>Portal area</th>
                                @foreach($actions as $actionKey => $actionLabel)
                                    <th>{{ $actionLabel }}</th>
                                @endforeach
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($areas as $areaKey => $areaMeta)
                                <tr class="{{ in_array($areaKey, ['users', 'kyc'], true) ? 'table-light' : '' }}">
                                    <td class="small font-weight-bold align-middle" style="min-width:140px;">
                                        {{ $areaMeta['label'] }}
                                        @if(in_array($areaKey, ['users', 'kyc'], true))
                                            <div class="text-primary font-weight-normal" style="font-size:0.7rem;">Protected area</div>
                                        @endif
                                    </td>
                                    @foreach($actions as $actionKey => $actionLabel)
                                        <td class="align-middle">
                                            @if(in_array($actionKey, $areaMeta['actions'], true))
                                                @php
                                                    $currentVal = 'inherit';
                                                    if (isset($custom[$areaKey]) && array_key_exists($actionKey, $custom[$areaKey])) {
                                                        $currentVal = $custom[$areaKey][$actionKey] ? 'allow' : 'deny';
                                                    }
                                                    $roleDefault = $staffMember->adminRole?->hasPermission($areaKey, $actionKey) ? 'On' : 'Off';
                                                @endphp
                                                <select name="overrides[{{ $areaKey }}][{{ $actionKey }}]" class="custom-select custom-select-sm" style="min-width:95px;font-size:0.76rem;">
                                                    <option value="inherit" {{ $currentVal === 'inherit' ? 'selected' : '' }}>Role ({{ $roleDefault }})</option>
                                                    <option value="allow" {{ $currentVal === 'allow' ? 'selected' : '' }}>Allow</option>
                                                    <option value="deny" {{ $currentVal === 'deny' ? 'selected' : '' }}>Deny</option>
                                                </select>
                                            @else
                                                <span class="text-muted small">&mdash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</form>
@endsection
