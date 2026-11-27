@extends('layouts.admin')

@section('title', 'Users & organisations — AGENT Staff Portal')

@section('content')
@php
    $viewer = auth()->user();
    $tabs = [
        'all' => ['label' => 'All', 'count' => $counts['all']],
        'customers' => ['label' => 'Customers', 'count' => $counts['customers']],
        'owners' => ['label' => 'Owners and landlords', 'count' => $counts['owners']],
        'agents' => ['label' => 'Agents', 'count' => $counts['agents']],
        'companies' => ['label' => 'Companies', 'count' => $counts['companies']],
        'lawyers' => ['label' => 'Lawyers', 'count' => $counts['lawyers']],
        'surveyors' => ['label' => 'Surveyors', 'count' => $counts['surveyors']],
        'valuers' => ['label' => 'Valuers', 'count' => $counts['valuers']],
    ];
@endphp

<!-- Page Header -->
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3">
    <div class="mb-2 mb-md-0">
        <h1 class="portal-heading font-weight-bold h3 mb-1">Users &amp; organisations</h1>
        <p class="text-muted mb-0">Everyone with an AGENT account. New accounts are assigned to a marketer automatically.</p>
    </div>
    <div class="d-flex flex-wrap" style="gap:10px;">
        @if($viewer->hasAdminPermission('users', 'export'))
            <a href="{{ route('admin.users.export', request()->query()) }}" class="btn btn-portal-soft">Export list</a>
        @endif
        @if($viewer->hasAdminPermission('assignments', 'view'))
            <a href="{{ route('admin.assignments.index') }}" class="btn btn-portal-outline">Assignment rules</a>
        @endif
    </div>
</div>

<!-- Underlined Account Type Tabs -->
<div class="portal-tabs mb-3">
    @foreach($tabs as $key => $meta)
        <a href="{{ route('admin.users.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
           class="portal-tab {{ $tab === $key ? 'active' : '' }}">
            <span>{{ $meta['label'] }}</span>
            <span class="portal-tab-count">{{ number_format($meta['count']) }}</span>
        </a>
    @endforeach
</div>

<!-- Search & Pill Filters -->
<form method="GET" action="{{ route('admin.users.index') }}" class="mb-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:10px;">
        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
            <div class="input-group input-group-sm" style="width:280px;max-width:100%;">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-right-0 text-muted" style="border-radius:9999px 0 0 9999px;">
                        <i class="fas fa-search"></i>
                    </span>
                </div>
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control border-left-0"
                       placeholder="Search by name, email, phone or user ID"
                       style="border-radius:0 9999px 9999px 0;height:34px;">
            </div>

            <select name="kyc" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
                <option value="">KYC: Any</option>
                <option value="not_started" {{ request('kyc') === 'not_started' ? 'selected' : '' }}>KYC: Not started</option>
                <option value="in_review" {{ request('kyc') === 'in_review' ? 'selected' : '' }}>KYC: In review</option>
                <option value="verified" {{ request('kyc') === 'verified' ? 'selected' : '' }}>KYC: Verified</option>
                <option value="resubmission_needed" {{ request('kyc') === 'resubmission_needed' ? 'selected' : '' }}>KYC: Resubmission</option>
            </select>

            <select name="marketer" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
                <option value="">Marketer: Any</option>
                <option value="unassigned" {{ request('marketer') === 'unassigned' ? 'selected' : '' }}>Marketer: Unassigned</option>
                @foreach($marketers as $marketer)
                    <option value="{{ $marketer->id }}" {{ (string) request('marketer') === (string) $marketer->id ? 'selected' : '' }}>
                        {{ $marketer->name }}
                    </option>
                @endforeach
            </select>

            <select name="state" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
                <option value="">State: Any</option>
                @foreach($states as $state)
                    <option value="{{ $state }}" {{ request('state') === $state ? 'selected' : '' }}>State: {{ $state }}</option>
                @endforeach
            </select>

            <select name="status" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
                <option value="">Status: Any</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Status: Active</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Status: Pending</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Status: Suspended</option>
            </select>
        </div>

        <div class="d-flex align-items-center" style="gap:8px;">
            <select name="joined" class="custom-select custom-select-sm w-auto text-white border-0 font-weight-semibold"
                    style="background-color:#2046E5;border-radius:9999px;height:34px;padding:0.35rem 1.8rem 0.35rem 1rem;"
                    onchange="this.form.submit()">
                <option value="all" {{ request('joined', 'all') === 'all' ? 'selected' : '' }}>Joined: All time</option>
                <option value="7" {{ request('joined') === '7' ? 'selected' : '' }}>Joined: Last 7 days</option>
                <option value="30" {{ request('joined') === '30' ? 'selected' : '' }}>Joined: Last 30 days</option>
                <option value="90" {{ request('joined') === '90' ? 'selected' : '' }}>Joined: Last 90 days</option>
            </select>
            @if(request()->hasAny(['search', 'kyc', 'marketer', 'state', 'status', 'joined']))
                <a href="{{ route('admin.users.index', ['tab' => $tab]) }}" class="btn btn-sm btn-link text-muted">Reset</a>
            @endif
        </div>
    </div>
</form>

<!-- Users Table Card -->
<div class="portal-card">
    <div class="table-responsive">
        <table class="table portal-table mb-0">
            <thead>
            <tr>
                <th>User</th>
                <th>Account type</th>
                <th>KYC</th>
                <th>Marketer</th>
                <th>Area</th>
                <th>Joined</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            @forelse($users as $user)
                @php
                    $kycStatus = $user->kycVerification?->identity_status;
                    $isPartner = $user->requiresAdminApproval();
                    $typeLabel = ucfirst(str_replace('-', ' ', $user->account_type));
                    if ($user->account_type === 'professional' && $user->professionalProfile?->profession_type) {
                        $typeLabel = ucfirst($user->professionalProfile->profession_type);
                    }
                    $areaText = trim(($user->lga ?: '') . ', ' . ($user->state ?: ''), ', ');
                @endphp
                <tr style="cursor:pointer;" onclick="window.location='{{ route('admin.users.show', $user) }}'">
                    <td>
                        <div class="d-flex align-items-center">
                            <span class="portal-avatar mr-3">{{ $user->initials() }}</span>
                            <div>
                                <a href="{{ route('admin.users.show', $user) }}" class="font-weight-bold text-dark text-decoration-none d-block">
                                    {{ $user->name }}
                                </a>
                                <span class="small text-muted">{{ $user->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="text-dark font-weight-medium">{{ $typeLabel }}</td>
                    <td>
                        @if($kycStatus === 'verified' && (!$isPartner || $user->approval_status === 'approved'))
                            <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Verified</span>
                        @elseif($kycStatus === 'verified')
                            <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Level 1 complete</span>
                        @elseif($kycStatus === 'resubmission_needed')
                            <span class="portal-badge badge-soft-warning"><i class="fas fa-exclamation-triangle"></i> Resubmission needed</span>
                        @elseif($kycStatus === 'submitted')
                            <span class="portal-badge badge-soft-primary"><i class="fas fa-sync-alt"></i> {{ $isPartner ? 'Level 2 in review' : 'Level 1 in review' }}</span>
                        @elseif($kycStatus === 'rejected')
                            <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Rejected</span>
                        @else
                            <span class="portal-badge badge-soft-muted"><i class="far fa-file"></i> Not started</span>
                        @endif
                    </td>
                    <td>
                        @if($user->accountOfficer)
                            <span class="text-dark">{{ $user->accountOfficer->name }}</span>
                        @else
                            <span class="text-muted">Not assigned</span>
                        @endif
                    </td>
                    <td class="text-dark">{{ $areaText ?: '—' }}</td>
                    <td class="text-muted">{{ $user->created_at?->format('j M Y') ?? '—' }}</td>
                    <td>
                        @if($user->approval_status === 'suspended')
                            <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Suspended</span>
                        @elseif($user->approval_status === 'rejected')
                            <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Rejected</span>
                        @elseif($user->approval_status === 'pending' && $isPartner)
                            <span class="portal-badge badge-soft-warning"><i class="far fa-clock"></i> Pending</span>
                        @else
                            <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Active</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">
                        No users match your current filter selection.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between px-4 py-3 border-top">
        <div class="small text-muted mb-2 mb-sm-0">
            @if($users->total() > 0)
                Showing {{ $users->firstItem() }} to {{ $users->lastItem() }} of {{ number_format($users->total()) }}
            @else
                Showing 0 results
            @endif
        </div>
        <div>
            {{ $users->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
