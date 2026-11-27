@extends('layouts.admin')

@section('title', 'Invite / Onboard Staff — AGENT Staff Portal')

@section('content')
<div class="mb-3">
    <div class="small text-muted mb-1">
        <a href="{{ route('admin.staff.index') }}" class="text-muted">Staff &amp; roles</a>
        <span class="mx-1">/</span>
        <span>Invite staff</span>
    </div>
    <h1 class="portal-heading font-weight-bold h3 mb-1">Onboard new staff member</h1>
    <p class="text-muted mb-0">Create a staff portal account, assign their role &amp; discipline, and optionally configure custom page permissions.</p>
</div>

<form method="POST" action="{{ route('admin.staff.store') }}">
    @csrf
    <div class="row">
        <!-- Main Form Column -->
        <div class="col-lg-7 mb-4">
            <div class="portal-card p-4 mb-4">
                <h2 class="portal-heading font-weight-bold h6 mb-3">Staff profile &amp; contact</h2>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Full name</label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control" placeholder="e.g. Tunde Bello" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Work email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="tunde.bello@agent.ng" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Dial code</label>
                        <input type="text" name="dial_code" value="{{ old('dial_code', '+234') }}" class="form-control" required>
                    </div>
                    <div class="form-group col-md-5">
                        <label class="small font-weight-bold">Phone number</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="8031124590" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Staff discipline</label>
                        <select name="staff_role" class="form-control" required>
                            <option value="marketer" {{ old('staff_role', 'marketer') === 'marketer' ? 'selected' : '' }}>Marketer</option>
                            <option value="valuer" {{ old('staff_role') === 'valuer' ? 'selected' : '' }}>Valuer</option>
                            <option value="lawyer" {{ old('staff_role') === 'lawyer' ? 'selected' : '' }}>Lawyer</option>
                            <option value="surveyor" {{ old('staff_role') === 'surveyor' ? 'selected' : '' }}>Surveyor</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Portal role (permissions)</label>
                        <select name="admin_role_id" class="form-control" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ (string) old('admin_role_id') === (string) $role->id ? 'selected' : '' }}>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Team or area</label>
                        <input type="text" name="team_area" value="{{ old('team_area') }}" class="form-control" placeholder="e.g. Lagos Island, Yaba" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">State</label>
                        <input type="text" name="state" value="{{ old('state', 'Lagos') }}" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">LGA / City</label>
                        <input type="text" name="lga" value="{{ old('lga', 'Ikeja') }}" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Initial status</label>
                        <select name="staff_status" class="form-control" required>
                            <option value="active" {{ old('staff_status', 'active') === 'active' ? 'selected' : '' }}>Active (immediate access)</option>
                            <option value="invited" {{ old('staff_status') === 'invited' ? 'selected' : '' }}>Invited (pending sign-in)</option>
                        </select>
                    </div>
                </div>

                <hr>
                <h2 class="portal-heading font-weight-bold h6 mb-3">Sign-in credentials</h2>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Temporary password</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Confirm password</label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                    </div>
                </div>

                <div class="custom-control custom-switch mt-1">
                    <input type="checkbox" class="custom-control-input" id="twoFactorCreate" name="two_factor_enabled" value="1" {{ old('two_factor_enabled', true) ? 'checked' : '' }}>
                    <label class="custom-control-label small font-weight-medium" for="twoFactorCreate">Enable two-step email verification on sign-in</label>
                </div>
            </div>

            <div class="d-flex justify-content-end" style="gap:10px;">
                <a href="{{ route('admin.staff.index') }}" class="btn btn-portal-soft">Cancel</a>
                <button type="submit" class="btn btn-portal-primary">Create staff account</button>
            </div>
        </div>

        <!-- Per-Staff Explicit Access Overrides Column -->
        <div class="col-lg-5">
            <div class="portal-card p-4">
                <h2 class="portal-heading font-weight-bold h6 mb-1">Per-staff page access overrides</h2>
                <p class="small text-muted mb-3">
                    Staff cannot access <strong>Users &amp; organisations</strong> or <strong>KYC &amp; verification</strong> unless allowed by their role or explicitly granted below.
                </p>

                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                        <tr class="text-muted small">
                            <th>Area</th>
                            <th>View</th>
                            <th>Edit / Approve</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach(['users', 'kyc', 'properties', 'requests', 'assignments', 'staff_roles'] as $areaKey)
                            @php $meta = $areas[$areaKey]; @endphp
                            <tr>
                                <td class="small font-weight-bold align-middle">{{ $meta['label'] }}</td>
                                <td class="align-middle">
                                    <select name="overrides[{{ $areaKey }}][view]" class="custom-select custom-select-sm">
                                        <option value="inherit">Role default</option>
                                        <option value="allow" {{ old("overrides.{$areaKey}.view") === 'allow' ? 'selected' : '' }}>Allow</option>
                                        <option value="deny" {{ old("overrides.{$areaKey}.view") === 'deny' ? 'selected' : '' }}>Deny</option>
                                    </select>
                                </td>
                                <td class="align-middle">
                                    @php $secondAction = in_array('approve', $meta['actions'], true) ? 'approve' : (in_array('create_edit', $meta['actions'], true) ? 'create_edit' : null); @endphp
                                    @if($secondAction)
                                        <select name="overrides[{{ $areaKey }}][{{ $secondAction }}]" class="custom-select custom-select-sm">
                                            <option value="inherit">Role default</option>
                                            <option value="allow" {{ old("overrides.{$areaKey}.{$secondAction}") === 'allow' ? 'selected' : '' }}>Allow</option>
                                            <option value="deny" {{ old("overrides.{$areaKey}.{$secondAction}") === 'deny' ? 'selected' : '' }}>Deny</option>
                                        </select>
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
