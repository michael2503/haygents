@extends('layouts.admin')

@section('title', 'KYC & verification — AGENT Staff Portal')

@section('content')
@php
    $viewer = auth()->user();
    $tabs = [
        'waiting' => ['label' => 'Waiting', 'count' => $waitingTotal],
        'level_1' => ['label' => 'Level 1', 'count' => $waitingLevel1],
        'level_2' => ['label' => 'Level 2', 'count' => $waitingLevel2],
        'resubmission' => ['label' => 'Resubmission requested', 'count' => $resubmissionCount],
        'approved' => ['label' => 'Approved', 'count' => null],
        'rejected' => ['label' => 'Rejected', 'count' => null],
    ];
@endphp

<!-- Header -->
<div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-3">
    <div class="mb-2 mb-sm-0">
        <h1 class="portal-heading font-weight-bold h3 mb-1">KYC &amp; verification</h1>
        <p class="text-muted mb-0">Level 1 is for everyone. Level 2 is for professionals and companies, and only Level 2 can show &ldquo;Verified&rdquo;.</p>
    </div>
    @if($viewer->hasAdminPermission('kyc', 'export'))
        <a href="{{ route('admin.kyc.export', request()->query()) }}" class="btn btn-portal-soft">Export</a>
    @endif
</div>

<!-- 4 KPI Cards -->
<div class="row mb-4">
    <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="portal-stat-card">
            <div class="portal-stat-label">Waiting for review</div>
            <div class="portal-stat-value">{{ number_format($waitingTotal) }}</div>
            <div class="portal-stat-sub">{{ $waitingLevel1 }} Level 1 &middot; {{ $waitingLevel2 }} Level 2</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="portal-stat-card">
            <div class="portal-stat-label">Resubmission requested</div>
            <div class="portal-stat-value">{{ number_format($resubmissionCount) }}</div>
            <div class="portal-stat-sub">Users have been notified</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-sm-0">
        <div class="portal-stat-card">
            <div class="portal-stat-label">Approved this week</div>
            <div class="portal-stat-value">{{ number_format($approvedThisWeek) }}</div>
            <div class="portal-stat-sub">{{ $approvedWeekLevel1 }} Level 1 &middot; {{ $approvedWeekLevel2 }} Level 2</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="portal-stat-card">
            <div class="portal-stat-label">Average review time</div>
            <div class="portal-stat-value">{{ $avgDays !== null ? $avgDays . ' days' : '—' }}</div>
            <div class="portal-stat-sub">Target: 2 working days</div>
        </div>
    </div>
</div>

<!-- Underlined Status Tabs -->
<div class="portal-tabs mb-3">
    @foreach($tabs as $key => $meta)
        <a href="{{ route('admin.kyc.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
           class="portal-tab {{ $tab === $key ? 'active' : '' }}">
            <span>{{ $meta['label'] }}</span>
            @if($meta['count'] !== null)
                <span class="portal-tab-count">{{ $meta['count'] }}</span>
            @endif
        </a>
    @endforeach
</div>

<!-- Search & Pill Filters -->
<form method="GET" action="{{ route('admin.kyc.index') }}" class="mb-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <div class="input-group input-group-sm" style="width:290px;max-width:100%;">
            <div class="input-group-prepend">
                <span class="input-group-text bg-white border-right-0 text-muted" style="border-radius:9999px 0 0 9999px;">
                    <i class="fas fa-search"></i>
                </span>
            </div>
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-control border-left-0"
                   placeholder="Search by name, user ID or document number"
                   style="border-radius:0 9999px 9999px 0;height:34px;">
        </div>

        <select name="account_type" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
            <option value="">Account type: Any</option>
            <option value="customer" {{ request('account_type') === 'customer' ? 'selected' : '' }}>Customer</option>
            <option value="property-owner" {{ request('account_type') === 'property-owner' ? 'selected' : '' }}>Property owner</option>
            <option value="agent" {{ request('account_type') === 'agent' ? 'selected' : '' }}>Agent</option>
            <option value="company" {{ request('account_type') === 'company' ? 'selected' : '' }}>Company</option>
            <option value="lawyer" {{ request('account_type') === 'lawyer' ? 'selected' : '' }}>Lawyer</option>
            <option value="surveyor" {{ request('account_type') === 'surveyor' ? 'selected' : '' }}>Surveyor</option>
            <option value="valuer" {{ request('account_type') === 'valuer' ? 'selected' : '' }}>Valuer</option>
        </select>

        <select name="reviewer_id" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
            <option value="">Reviewer: Any</option>
            <option value="unassigned" {{ request('reviewer_id') === 'unassigned' ? 'selected' : '' }}>Reviewer: Not assigned</option>
            @foreach($reviewers as $rev)
                <option value="{{ $rev->id }}" {{ (string) request('reviewer_id') === (string) $rev->id ? 'selected' : '' }}>
                    {{ $rev->name }}
                </option>
            @endforeach
        </select>

        <select name="submitted" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
            <option value="all" {{ request('submitted', 'all') === 'all' ? 'selected' : '' }}>Submitted: Any</option>
            <option value="7" {{ request('submitted') === '7' ? 'selected' : '' }}>Submitted: Last 7 days</option>
            <option value="30" {{ request('submitted') === '30' ? 'selected' : '' }}>Submitted: Last 30 days</option>
        </select>
    </div>
</form>

<!-- Applicant Table -->
<div class="portal-card">
    <div class="table-responsive">
        <table class="table portal-table mb-0">
            <thead>
            <tr>
                <th>Applicant</th>
                <th>Level</th>
                <th>Account type</th>
                <th>Documents</th>
                <th>Submitted</th>
                <th>Reviewer</th>
                <th>Status</th>
                <th class="text-right"></th>
            </tr>
            </thead>
            <tbody>
            @forelse($applicants as $applicant)
                @php
                    $kyc = $applicant->kycVerification;
                    $isLevel2 = $applicant->requiresAdminApproval();
                    $typeLabel = ucfirst(str_replace('-', ' ', $applicant->account_type));
                    if ($applicant->account_type === 'professional' && $applicant->professionalProfile?->profession_type) {
                        $typeLabel = ucfirst($applicant->professionalProfile->profession_type);
                    }
                    $uploadedCount = 0;
                    if ($kyc) {
                        foreach (['id_front_path', 'id_back_path', 'proof_of_address_path', 'passport_photo_path'] as $col) {
                            if (!empty($kyc->{$col})) $uploadedCount++;
                        }
                    }
                    $uploadedCount += $applicant->documents->count();
                    $expectedCount = $isLevel2 ? max($uploadedCount, 5) : 4;
                    $areaText = trim(($applicant->lga ?: '') . ', ' . ($applicant->state ?: ''), ', ');
                    $submittedDate = $kyc?->completed_at ?? $applicant->updated_at;
                @endphp
                <tr style="cursor:pointer;" onclick="window.location='{{ route('admin.kyc.show', $applicant) }}'">
                    <td>
                        <div class="d-flex align-items-center">
                            <span class="portal-avatar mr-3">{{ $applicant->initials() }}</span>
                            <div>
                                <div class="font-weight-bold text-dark">{{ $applicant->name }}</div>
                                <div class="small text-muted">USR-{{ $applicant->id }} &middot; {{ $areaText ?: 'Nigeria' }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="text-dark font-weight-medium">{{ $isLevel2 ? 'Level 2' : 'Level 1' }}</td>
                    <td class="text-dark">{{ $typeLabel }}</td>
                    <td class="text-dark">
                        @if($kyc?->identity_status === 'resubmission_needed' && $kyc?->resubmission_reason)
                            <span class="text-warning font-weight-medium">{{ \Illuminate\Support\Str::limit($kyc->resubmission_reason, 22) }}</span>
                        @else
                            {{ $uploadedCount }} of {{ $expectedCount }}
                        @endif
                    </td>
                    <td class="text-dark">{{ $submittedDate?->format('j M Y') ?? '—' }}</td>
                    <td>
                        @if($kyc?->reviewer)
                            <span class="text-dark">{{ $kyc->reviewer->name }}</span>
                        @else
                            <span class="text-muted">Not assigned</span>
                        @endif
                    </td>
                    <td>
                        @if($kyc?->identity_status === 'resubmission_needed')
                            <span class="portal-badge badge-soft-warning"><i class="fas fa-exclamation-triangle"></i> Resubmission requested</span>
                        @elseif($applicant->approval_status === 'rejected' || $kyc?->identity_status === 'rejected')
                            <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Rejected</span>
                        @elseif($kyc?->identity_status === 'verified' && (!$isLevel2 || $applicant->approval_status === 'approved'))
                            <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Approved</span>
                        @elseif($kyc?->reviewer_id)
                            <span class="portal-badge badge-soft-primary"><i class="fas fa-sync-alt"></i> In review</span>
                        @else
                            <span class="portal-badge badge-soft-warning"><i class="far fa-clock"></i> Waiting</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('admin.kyc.show', $applicant) }}" class="font-weight-semibold small" style="color:#2046E5;">
                            {{ $kyc?->identity_status === 'resubmission_needed' || $kyc?->identity_status === 'verified' ? 'View' : 'Review' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        No KYC applications match this filter right now.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between px-4 py-3 border-top">
        <div class="small text-muted mb-2 mb-sm-0">
            @if($applicants->total() > 0)
                Showing {{ $applicants->firstItem() }} to {{ $applicants->lastItem() }} of {{ number_format($applicants->total()) }}
            @else
                Showing 0 results
            @endif
        </div>
        <div>
            {{ $applicants->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
