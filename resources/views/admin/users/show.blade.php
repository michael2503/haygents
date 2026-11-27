@extends('layouts.admin')

@section('title', $userRecord->name . ' — User Detail — AGENT Staff Portal')

@section('content')
@php
    $viewer = auth()->user();
    $canEdit = $viewer->hasAdminPermission('users', 'create_edit');
    $canViewKyc = $viewer->hasAdminPermission('kyc', 'view');
    $kyc = $userRecord->kycVerification;
    $typeLabel = ucfirst(str_replace('-', ' ', $userRecord->account_type));
    if ($userRecord->account_type === 'professional' && $userRecord->professionalProfile?->profession_type) {
        $typeLabel = ucfirst($userRecord->professionalProfile->profession_type);
    }
    $subTabs = [
        'profile' => ['label' => 'Profile', 'count' => null],
        'kyc' => ['label' => 'KYC', 'count' => null],
        'properties' => ['label' => 'Properties', 'count' => $userRecord->properties->count()],
        'requests' => ['label' => 'Requests', 'count' => $userRecord->propertyRequests->count()],
        'transactions' => ['label' => 'Transactions', 'count' => $userRecord->referralCommissionsEarned->count()],
        'referrals' => ['label' => 'Referrals', 'count' => $userRecord->referrals->count()],
        'activity' => ['label' => 'Activity', 'count' => $auditLogs->count()],
    ];
@endphp

<!-- Breadcrumb & Header -->
<div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between mb-3">
    <div class="d-flex align-items-center mb-3 mb-lg-0">
        <span class="portal-avatar portal-avatar-lg mr-3">{{ $userRecord->initials() }}</span>
        <div>
            <div class="small text-muted mb-1">
                <a href="{{ route('admin.users.index') }}" class="text-muted">Users &amp; organisations</a>
                <span class="mx-1">/</span>
                <span>{{ $userRecord->name }}</span>
            </div>
            <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                <h1 class="portal-heading font-weight-bold h4 mb-0 mr-2">{{ $userRecord->name }}</h1>
                <span class="portal-badge badge-soft-muted"><i class="far fa-id-badge"></i> {{ $typeLabel }}</span>

                @if($kyc?->identity_status === 'verified')
                    <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Level 1 KYC complete</span>
                @elseif($kyc?->identity_status === 'submitted')
                    <span class="portal-badge badge-soft-primary"><i class="fas fa-sync-alt"></i> KYC in review</span>
                @elseif($kyc?->identity_status === 'resubmission_needed')
                    <span class="portal-badge badge-soft-warning"><i class="fas fa-exclamation-triangle"></i> Resubmission needed</span>
                @else
                    <span class="portal-badge badge-soft-muted">KYC not started</span>
                @endif

                @if($userRecord->approval_status === 'suspended')
                    <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Suspended</span>
                @else
                    <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Active</span>
                @endif
            </div>
        </div>
    </div>

    @if($canEdit)
        <div class="d-flex flex-wrap" style="gap:10px;">
            <form method="POST" action="{{ route('admin.users.reset-2fa', $userRecord) }}">
                @csrf
                <button type="submit" class="btn btn-portal-soft">Reset 2FA</button>
            </form>

            <button type="button" class="btn btn-portal-outline" data-toggle="modal" data-target="#reassignMarketerModal">
                Reassign marketer
            </button>

            <form method="POST" action="{{ route('admin.users.toggle-suspend', $userRecord) }}">
                @csrf
                @if($userRecord->approval_status === 'suspended')
                    <button type="submit" class="btn btn-portal-primary">Restore account</button>
                @else
                    <button type="submit" class="btn btn-portal-danger-soft">Suspend account</button>
                @endif
            </form>
        </div>
    @endif
</div>

<!-- Sub-tabs -->
<div class="portal-tabs mb-4">
    @foreach($subTabs as $key => $meta)
        <a href="{{ route('admin.users.show', [$userRecord, 'section' => $key]) }}"
           class="portal-tab {{ $subTab === $key ? 'active' : '' }}">
            <span>{{ $meta['label'] }}</span>
            @if($meta['count'] !== null && $meta['count'] > 0)
                <span class="portal-tab-count">{{ $meta['count'] }}</span>
            @endif
        </a>
    @endforeach
</div>

@if($subTab === 'profile')
    <div class="row">
        <!-- Left 8 Cols -->
        <div class="col-lg-8">
            <!-- Personal Details -->
            <div class="portal-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="portal-heading font-weight-bold h6 mb-0">Personal details</h2>
                    @if($canEdit)
                        <a href="#editUserModal" data-toggle="modal" class="small font-weight-semibold" style="color:#2046E5;">Edit</a>
                    @endif
                </div>

                <div class="row py-2 border-bottom">
                    <div class="col-sm-4 text-muted small">User ID</div>
                    <div class="col-sm-8 font-weight-bold text-dark">USR-{{ $userRecord->id }}</div>
                </div>
                <div class="row py-2 border-bottom">
                    <div class="col-sm-4 text-muted small">Email</div>
                    <div class="col-sm-8 font-weight-bold text-dark">
                        {{ $userRecord->email }}
                        @if($userRecord->email_verified_at)
                            <span class="badge badge-light text-success ml-1">Verified</span>
                        @endif
                    </div>
                </div>
                <div class="row py-2 border-bottom">
                    <div class="col-sm-4 text-muted small">Phone</div>
                    <div class="col-sm-8 font-weight-bold text-dark">{{ trim(($userRecord->dial_code ?? '') . ' ' . ($userRecord->phone ?? '—')) }}</div>
                </div>
                <div class="row py-2 border-bottom">
                    <div class="col-sm-4 text-muted small">Location</div>
                    <div class="col-sm-8 font-weight-bold text-dark">
                        {{ trim(($userRecord->lga ?: '') . ', ' . ($userRecord->state ?: '') . ', ' . ($userRecord->country ?: ''), ', ') ?: '—' }}
                    </div>
                </div>
                <div class="row py-2 border-bottom">
                    <div class="col-sm-4 text-muted small">Joined</div>
                    <div class="col-sm-8 font-weight-bold text-dark">
                        {{ $userRecord->created_at?->format('j F Y') ?? '—' }}
                    </div>
                </div>
                <div class="row py-2 border-bottom">
                    <div class="col-sm-4 text-muted small">Sign-in security</div>
                    <div class="col-sm-8 font-weight-bold text-dark">
                        {{ $userRecord->two_factor_enabled ? 'Two-step sign-in on (email OTP)' : 'Password only (2FA off)' }}
                    </div>
                </div>
                <div class="row pt-2">
                    <div class="col-sm-4 text-muted small">Referral code</div>
                    <div class="col-sm-8 font-weight-bold text-dark">
                        {{ $userRecord->referral_code ?: '—' }}
                        &middot; {{ $userRecord->referrals->count() }} referrals, {{ $userRecord->referralCommissionsEarned->where('status', 'paid')->count() }} commission paid
                    </div>
                </div>
            </div>

            <!-- Properties Table -->
            <div class="portal-card mb-4">
                <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                    <h2 class="portal-heading font-weight-bold h6 mb-0">Properties</h2>
                    <a href="{{ route('admin.users.show', [$userRecord, 'section' => 'properties']) }}" class="small font-weight-semibold" style="color:#2046E5;">
                        View all {{ $userRecord->properties->count() }}
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table portal-table mb-0">
                        <thead>
                        <tr>
                            <th>Property</th>
                            <th>Purpose</th>
                            <th>Marketer</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($userRecord->properties->take(5) as $property)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $property->title }} &middot; {{ $property->ref_code }}</div>
                                    <div class="small text-muted">{{ trim(($property->street_address ?: $property->address_area) . ', ' . $property->city, ', ') }}</div>
                                </td>
                                <td class="text-dark">{{ ucfirst($property->purpose) }}</td>
                                <td class="text-dark">{{ $property->accountOfficer?->name ?? 'Unassigned' }}</td>
                                <td>
                                    @if($property->is_paused)
                                        <span class="portal-badge badge-soft-muted"><i class="far fa-pause-circle"></i> Paused</span>
                                    @elseif($property->is_approved && $property->approval_status === 'approved')
                                        <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Live</span>
                                    @elseif($property->approval_status === 'rejected')
                                        <span class="portal-badge badge-soft-warning"><i class="fas fa-exclamation-triangle"></i> Changes required</span>
                                    @else
                                        <span class="portal-badge badge-soft-primary"><i class="fas fa-sync-alt"></i> In review</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No properties listed by this user yet.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right 4 Cols -->
        <div class="col-lg-4">
            <!-- Assigned Marketer -->
            <div class="portal-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="portal-heading font-weight-bold h6 mb-0">Assigned marketer</h2>
                    @if($canEdit)
                        <a href="#reassignMarketerModal" data-toggle="modal" class="small font-weight-semibold" style="color:#2046E5;">Reassign</a>
                    @endif
                </div>

                @if($userRecord->accountOfficer)
                    <div class="d-flex align-items-center mb-2">
                        <span class="portal-avatar mr-3">{{ $userRecord->accountOfficer->initials() }}</span>
                        <div>
                            <div class="font-weight-bold text-dark">{{ $userRecord->accountOfficer->name }}</div>
                            <div class="small text-muted">
                                {{ ucfirst((string) ($userRecord->accountOfficer->staff_role ?: 'Marketer')) }}
                                @if($userRecord->accountOfficer->team_area)
                                    &middot; {{ $userRecord->accountOfficer->team_area }}
                                @endif
                            </div>
                        </div>
                    </div>
                    <p class="small text-muted mb-0">
                        Account officer shown on this user's listings and incoming property requests.
                    </p>
                @else
                    <p class="small text-muted mb-0">No marketer or account officer has been assigned yet.</p>
                @endif
            </div>

            <!-- KYC Level 1 Checklist -->
            <div class="portal-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="portal-heading font-weight-bold h6 mb-0">KYC Level 1</h2>
                    @if($canViewKyc)
                        <a href="{{ route('admin.kyc.show', $userRecord) }}" class="small font-weight-semibold" style="color:#2046E5;">Open KYC</a>
                    @endif
                </div>

                @php
                    $checks = [
                        ['label' => 'Legal personal details', 'done' => (bool) $kyc?->legal_details_completed_at],
                        ['label' => 'Government ID (' . strtoupper(str_replace('_', ' ', (string) ($kyc?->id_type ?? 'ID'))) . ')', 'done' => (bool) $kyc?->government_id_completed_at],
                        ['label' => 'Proof of address', 'done' => (bool) $kyc?->proof_of_address_completed_at],
                        ['label' => 'Live selfie / passport photo', 'done' => (bool) $kyc?->passport_photo_completed_at],
                    ];
                @endphp

                @foreach($checks as $check)
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <span class="small text-dark">
                            @if($check['done'])
                                <i class="far fa-check-circle text-success mr-2"></i>
                            @else
                                <i class="far fa-circle text-muted mr-2"></i>
                            @endif
                            {{ $check['label'] }}
                        </span>
                        <span class="small {{ $check['done'] ? 'text-muted' : 'text-warning' }}">
                            {{ $check['done'] ? 'Completed' : 'Pending' }}
                        </span>
                    </div>
                @endforeach

                @if($kyc?->reviewer && $kyc?->reviewed_at)
                    <div class="small text-muted mt-2 pt-2 border-top">
                        Reviewed by {{ $kyc->reviewer->name }}, on {{ $kyc->reviewed_at->format('j M Y') }}.
                    </div>
                @endif
            </div>

            <!-- Payout Account -->
            <div class="portal-card p-4 mb-4">
                <h2 class="portal-heading font-weight-bold h6 mb-3">Payout account</h2>
                @if($userRecord->bankAccount)
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Bank</span>
                        <span class="font-weight-bold text-dark">{{ $userRecord->bankAccount->bank_name }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Account</span>
                        <span class="font-weight-bold text-dark">•••• {{ substr((string) $userRecord->bankAccount->account_number, -4) }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Account name</span>
                        <span class="font-weight-bold text-dark">{{ $userRecord->bankAccount->account_name }}</span>
                    </div>
                @else
                    <p class="small text-muted mb-0">No bank account added by this user yet.</p>
                @endif
            </div>

            <!-- Internal Notes -->
            <div class="portal-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="portal-heading font-weight-bold h6 mb-0">Internal notes</h2>
                    @if($canEdit)
                        <a href="#addNoteModal" data-toggle="modal" class="small font-weight-semibold" style="color:#2046E5;">Add note</a>
                    @endif
                </div>

                @forelse($userRecord->internalNotes->sortByDesc('created_at')->take(3) as $note)
                    <div class="small text-dark mb-2 pb-2 border-bottom">
                        <div>{{ $note->note }}</div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">
                            — {{ $note->author?->name ?? 'Staff' }}, {{ $note->created_at?->format('j M') }}
                        </div>
                    </div>
                @empty
                    <p class="small text-muted mb-0">No internal notes recorded for this account yet.</p>
                @endforelse
            </div>
        </div>
    </div>

@elseif($subTab === 'kyc')
    <div class="portal-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="portal-heading font-weight-bold h6 mb-1">KYC &amp; Credential Summary</h2>
                <p class="small text-muted mb-0">Onboarding step: <strong>{{ $userRecord->registration_step }}</strong></p>
            </div>
            @if($canViewKyc)
                <a href="{{ route('admin.kyc.show', $userRecord) }}" class="btn btn-portal-primary btn-sm">Open full KYC review</a>
            @endif
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted">Legal full name</div>
                    <div class="font-weight-bold">{{ $kyc?->legal_full_name ?? 'Not submitted' }}</div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted">Government ID</div>
                    <div class="font-weight-bold">{{ $kyc?->id_type ? strtoupper(str_replace('_', ' ', $kyc->id_type)) . ' · ' . $kyc->id_number : 'Not submitted' }}</div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted">Proof of address</div>
                    <div class="font-weight-bold">{{ $kyc?->proof_of_address_type ? ucfirst(str_replace('_', ' ', $kyc->proof_of_address_type)) : 'Not submitted' }}</div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted">Identity status</div>
                    <div class="font-weight-bold">{{ ucfirst(str_replace('_', ' ', (string) ($kyc?->identity_status ?? 'not_started'))) }}</div>
                </div>
            </div>
        </div>
    </div>

@elseif($subTab === 'properties')
    <div class="portal-card">
        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
            <h2 class="portal-heading font-weight-bold h6 mb-0">All Properties ({{ $userRecord->properties->count() }})</h2>
        </div>
        <div class="table-responsive">
            <table class="table portal-table mb-0">
                <thead>
                <tr>
                    <th>Property</th>
                    <th>Purpose</th>
                    <th>Price</th>
                    <th>Marketer</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($userRecord->properties as $property)
                    <tr>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $property->title }} &middot; {{ $property->ref_code }}</div>
                            <div class="small text-muted">{{ $property->street_address ?: $property->address_area }}, {{ $property->city }}</div>
                        </td>
                        <td>{{ ucfirst($property->purpose) }}</td>
                        <td class="font-weight-bold">{{ $property->formatted_price }}</td>
                        <td>{{ $property->accountOfficer?->name ?? 'Unassigned' }}</td>
                        <td>
                            @if($property->is_paused)
                                <span class="portal-badge badge-soft-muted">Paused</span>
                            @elseif($property->is_approved)
                                <span class="portal-badge badge-soft-success">Live</span>
                            @elseif($property->approval_status === 'rejected')
                                <span class="portal-badge badge-soft-danger">Rejected</span>
                            @else
                                <span class="portal-badge badge-soft-primary">Pending</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No properties found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($subTab === 'requests')
    <div class="portal-card">
        <div class="px-4 py-3 border-bottom">
            <h2 class="portal-heading font-weight-bold h6 mb-0">Property Requests ({{ $userRecord->propertyRequests->count() }})</h2>
        </div>
        <div class="table-responsive">
            <table class="table portal-table mb-0">
                <thead>
                <tr>
                    <th>Reference</th>
                    <th>Property</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
                </thead>
                <tbody>
                @forelse($userRecord->propertyRequests as $req)
                    <tr>
                        <td class="font-weight-bold">{{ $req->reference }}</td>
                        <td>{{ $req->property?->title ?? '—' }}</td>
                        <td>{{ ucfirst($req->request_type) }}</td>
                        <td><span class="portal-badge badge-soft-primary">{{ ucfirst(str_replace('_', ' ', $req->status)) }}</span></td>
                        <td class="text-muted">{{ $req->created_at?->format('j M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No requests submitted by this user.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($subTab === 'transactions')
    <div class="portal-card">
        <div class="px-4 py-3 border-bottom">
            <h2 class="portal-heading font-weight-bold h6 mb-0">Referral Commissions &amp; Payouts</h2>
        </div>
        <div class="table-responsive">
            <table class="table portal-table mb-0">
                <thead>
                <tr>
                    <th>Referred user</th>
                    <th>Code</th>
                    <th>Rate</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($userRecord->referralCommissionsEarned as $comm)
                    <tr>
                        <td class="font-weight-bold">{{ $comm->referredUser?->name ?? 'User #' . $comm->referred_user_id }}</td>
                        <td>{{ $comm->referral_code_used }}</td>
                        <td>{{ $comm->commission_rate }}%</td>
                        <td class="font-weight-bold">₦{{ number_format((float) $comm->commission_amount, 2) }}</td>
                        <td><span class="portal-badge badge-soft-primary">{{ ucfirst($comm->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No commission transactions recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($subTab === 'referrals')
    <div class="portal-card">
        <div class="px-4 py-3 border-bottom">
            <h2 class="portal-heading font-weight-bold h6 mb-0">Referred Accounts ({{ $userRecord->referrals->count() }})</h2>
        </div>
        <div class="table-responsive">
            <table class="table portal-table mb-0">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Account type</th>
                    <th>Joined</th>
                </tr>
                </thead>
                <tbody>
                @forelse($userRecord->referrals as $refUser)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $refUser) }}" class="font-weight-bold">{{ $refUser->name }}</a></td>
                        <td>{{ $refUser->email }}</td>
                        <td>{{ ucfirst(str_replace('-', ' ', $refUser->account_type)) }}</td>
                        <td class="text-muted">{{ $refUser->created_at?->format('j M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No referred users yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@else
    <div class="portal-card p-4">
        <h2 class="portal-heading font-weight-bold h6 mb-3">Activity &amp; Audit History</h2>
        @forelse($auditLogs as $log)
            <div class="portal-timeline-item">
                <span class="portal-timeline-dot"><i class="fas fa-check"></i></span>
                <div class="font-weight-semibold text-dark small">{{ $log->description }}</div>
                <div class="text-muted small">{{ $log->actor?->name ?? 'System' }} &middot; {{ $log->created_at?->format('j M Y, g:i A') }}</div>
            </div>
        @empty
            <p class="text-muted small mb-0">No administrative audit actions recorded for this user yet.</p>
        @endforelse
    </div>
@endif

@if($canEdit)
<!-- Edit Personal Details Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('admin.users.update', $userRecord) }}" class="modal-content border-0 shadow" style="border-radius:14px;">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title portal-heading font-weight-bold">Edit personal details</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Full name</label>
                    <input type="text" name="name" value="{{ old('name', $userRecord->name) }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Email</label>
                    <input type="email" name="email" value="{{ old('email', $userRecord->email) }}" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group col-4">
                        <label class="small font-weight-bold">Dial code</label>
                        <input type="text" name="dial_code" value="{{ old('dial_code', $userRecord->dial_code) }}" class="form-control">
                    </div>
                    <div class="form-group col-8">
                        <label class="small font-weight-bold">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $userRecord->phone) }}" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label class="small font-weight-bold">State</label>
                        <input type="text" name="state" value="{{ old('state', $userRecord->state) }}" class="form-control">
                    </div>
                    <div class="form-group col-6">
                        <label class="small font-weight-bold">LGA / City</label>
                        <input type="text" name="lga" value="{{ old('lga', $userRecord->lga) }}" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-portal-soft" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-portal-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Reassign Marketer Modal -->
<div class="modal fade" id="reassignMarketerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('admin.users.reassign', $userRecord) }}" class="modal-content border-0 shadow" style="border-radius:14px;">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title portal-heading font-weight-bold">Assign / Reassign Marketer</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Select account officer</label>
                    <select name="account_officer_id" class="form-control">
                        <option value="">-- Unassign account officer --</option>
                        @foreach($marketers as $m)
                            <option value="{{ $m->id }}" {{ (int) $userRecord->account_officer_id === (int) $m->id ? 'selected' : '' }}>
                                {{ $m->name }} ({{ ucfirst((string) $m->staff_role) }}{{ $m->team_area ? ' · ' . $m->team_area : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-portal-soft" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-portal-primary">Update assignment</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Internal Note Modal -->
<div class="modal fade" id="addNoteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('admin.users.notes.store', $userRecord) }}" class="modal-content border-0 shadow" style="border-radius:14px;">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title portal-heading font-weight-bold">Add internal note</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Note (visible only to staff)</label>
                    <textarea name="note" rows="4" class="form-control" placeholder="Add call preference, verification context, or follow-up note..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-portal-soft" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-portal-primary">Save note</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
