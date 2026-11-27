@extends('layouts.admin')

@section('title', 'KYC Review: ' . $applicant->name . ' — AGENT Staff Portal')

@section('content')
@php
    $viewer = auth()->user();
    $canApprove = $viewer->hasAdminPermission('kyc', 'approve');
    $canAssign = $viewer->hasAdminPermission('kyc', 'create_edit');
    $isLevel2 = $applicant->requiresAdminApproval();
    $typeLabel = ucfirst(str_replace('-', ' ', $applicant->account_type));
    if ($applicant->account_type === 'professional' && $profile?->profession_type) {
        $typeLabel = ucfirst($profile->profession_type);
    }
    $submittedAt = $kyc?->completed_at ?? $applicant->updated_at;
@endphp

<!-- Header -->
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
    <div class="mb-2 mb-md-0">
        <div class="small text-muted mb-1">
            <a href="{{ route('admin.kyc.index') }}" class="text-muted">KYC &amp; verification</a>
            <span class="mx-1">/</span>
            <span>{{ $applicant->name }}</span>
        </div>
        <h1 class="portal-heading font-weight-bold h3 mb-2">
            {{ $isLevel2 ? 'Level 2' : 'Level 1' }} review: {{ $applicant->name }}
        </h1>
        <div class="d-flex flex-wrap align-items-center small text-muted" style="gap:10px;">
            <span><i class="far fa-id-card mr-1"></i> {{ $typeLabel }}</span>

            @if($kyc?->identity_status === 'verified' && (!$isLevel2 || $applicant->approval_status === 'approved'))
                <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Approved</span>
            @elseif($kyc?->identity_status === 'resubmission_needed')
                <span class="portal-badge badge-soft-warning"><i class="fas fa-exclamation-triangle"></i> Resubmission requested</span>
            @elseif($applicant->approval_status === 'rejected' || $kyc?->identity_status === 'rejected')
                <span class="portal-badge badge-soft-danger"><i class="far fa-times-circle"></i> Rejected</span>
            @elseif($kyc?->reviewer_id)
                <span class="portal-badge badge-soft-primary"><i class="fas fa-sync-alt"></i> In review ({{ $kyc->reviewer->name }})</span>
            @else
                <span class="portal-badge badge-soft-warning"><i class="far fa-clock"></i> Waiting</span>
            @endif

            <span><i class="far fa-calendar-alt mr-1"></i> Submitted {{ $submittedAt?->format('j M Y') ?? '—' }}</span>
        </div>
    </div>

    <div class="d-flex flex-wrap" style="gap:8px;">
        @if($viewer->hasAdminPermission('users', 'view'))
            <a href="{{ route('admin.users.show', $applicant) }}" class="btn btn-portal-soft">View user profile</a>
        @endif
        @if($canAssign)
            <form method="POST" action="{{ route('admin.kyc.assign-me', $applicant) }}">
                @csrf
                <button type="submit" class="btn btn-portal-outline">Assign to me</button>
            </form>
        @endif
    </div>
</div>

<!-- 3-Column Review Layout -->
<div class="row">
    <!-- Left Column: Documents + Level 1 Identity Checklist -->
    <div class="col-lg-3 mb-4">
        <div class="portal-card p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                <h2 class="portal-heading font-weight-bold h6 mb-0">Documents</h2>
                <span class="small font-weight-semibold" style="color:#2046E5;">{{ count($documentItems) }} uploaded</span>
            </div>

            @forelse($documentItems as $item)
                @php $isActive = $activeDoc && $activeDoc['key'] === $item['key']; @endphp
                <a href="{{ route('admin.kyc.show', [$applicant, 'doc' => $item['key']]) }}"
                   class="kyc-doc-item {{ $isActive ? 'active' : '' }}">
                    <i class="far fa-file-alt mt-1 mr-2 {{ $isActive ? 'text-primary' : 'text-muted' }}"></i>
                    <div class="min-w-0">
                        <div class="font-weight-semibold small {{ $isActive ? 'text-primary' : 'text-dark' }}">
                            {{ $item['label'] }}
                        </div>
                        <div class="mt-1">
                            @if($isActive)
                                <span class="small font-weight-semibold" style="color:#2046E5;">
                                    <i class="fas fa-sync-alt mr-1" style="font-size:0.7rem;"></i> Viewing
                                </span>
                            @elseif($item['status'] === 'checked')
                                <span class="portal-badge badge-soft-success"><i class="far fa-check-circle"></i> Checked</span>
                            @else
                                <span class="portal-badge badge-soft-warning"><i class="far fa-clock"></i> To check</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <p class="small text-muted mb-0 px-1">No document files have been uploaded by this user yet.</p>
            @endforelse
        </div>

        <!-- Level 1 Identity Checklist -->
        <div class="portal-card p-3">
            <h2 class="portal-heading font-weight-bold h6 mb-3">Level 1 identity</h2>
            @php
                $l1Checks = [
                    ['label' => 'Government ID', 'done' => (bool) $kyc?->government_id_completed_at],
                    ['label' => 'Legal full name & DOB', 'done' => (bool) $kyc?->legal_details_completed_at],
                    ['label' => 'Proof of address', 'done' => (bool) $kyc?->proof_of_address_completed_at],
                    ['label' => 'Live selfie match', 'done' => (bool) $kyc?->passport_photo_completed_at],
                ];
            @endphp
            @foreach($l1Checks as $chk)
                <div class="d-flex justify-content-between align-items-center py-2 small">
                    <span class="text-dark">
                        <i class="{{ $chk['done'] ? 'far fa-check-circle text-success' : 'far fa-circle text-muted' }} mr-2"></i>
                        {{ $chk['label'] }}
                    </span>
                    <span class="text-muted">{{ $chk['done'] ? 'Completed' : 'Pending' }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Center Column: Document Preview Canvas -->
    <div class="col-lg-5 mb-4">
        <div class="portal-card p-4 h-100 d-flex flex-column justify-content-between">
            @if($activeDoc)
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="portal-heading font-weight-bold h6 mb-0">{{ $activeDoc['label'] }}</h2>
                        <span class="small font-weight-semibold" style="color:#2046E5;">{{ $activeDoc['level'] }}</span>
                    </div>

                    @php
                        $docUrl = route('admin.kyc.document', [$applicant, $activeDoc['key']]);
                        $isPdf = str_contains(strtolower((string) ($activeDoc['mime_type'] ?? '')), 'pdf');
                    @endphp

                    <div class="border rounded bg-light d-flex align-items-center justify-content-center overflow-hidden mb-3"
                         style="min-height:420px;border-radius:12px;">
                        @if($isPdf)
                            <iframe src="{{ $docUrl }}" title="{{ $activeDoc['label'] }}" style="width:100%;height:460px;border:0;"></iframe>
                        @else
                            <img src="{{ $docUrl }}" alt="{{ $activeDoc['label'] }}" class="img-fluid" style="max-height:460px;object-fit:contain;">
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top small">
                    <span class="text-muted">
                        Uploaded {{ $activeDoc['uploaded_at']?->format('j M Y') ?? '—' }}
                        &middot; {{ strtoupper(pathinfo((string) $activeDoc['filename'], PATHINFO_EXTENSION) ?: 'FILE') }}
                    </span>
                    <div>
                        <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="font-weight-semibold mr-3" style="color:#2046E5;">Open full</a>
                        <a href="{{ $docUrl }}?download=1" class="font-weight-semibold" style="color:#2046E5;">Download</a>
                    </div>
                </div>
            @else
                <div class="text-center text-muted py-5 my-auto">
                    <i class="far fa-folder-open fa-2x mb-2"></i>
                    <p class="mb-0">Select a submitted document from the left panel to preview it here.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Right Column: Register Check + Compliance Decision -->
    <div class="col-lg-4 mb-4">
        <!-- Register / Identity Metadata Check -->
        <div class="portal-card p-4 mb-4">
            <h2 class="portal-heading font-weight-bold h6 mb-3">Register check</h2>

            @if($profile)
                @if($profile->profession_type === 'surveyor')
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">SURCON number</span>
                        <span class="font-weight-bold text-dark">{{ $profile->surcon_registration_number ?: '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Practising licence</span>
                        <span class="font-weight-bold text-dark">{{ $profile->practising_licence_number ?: '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Year registered</span>
                        <span class="font-weight-bold text-dark">{{ $profile->year_registered ?: '—' }}</span>
                    </div>
                @elseif($profile->profession_type === 'lawyer')
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Supreme Court No.</span>
                        <span class="font-weight-bold text-dark">{{ $profile->supreme_court_enrolment_number ?: '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">NBA Branch &amp; Seal</span>
                        <span class="font-weight-bold text-dark">{{ trim(($profile->nba_branch ?: '') . ' · ' . ($profile->nba_seal_number ?: ''), ' ·') ?: '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Year called to Bar</span>
                        <span class="font-weight-bold text-dark">{{ $profile->year_called_to_bar ?: '—' }}</span>
                    </div>
                @elseif($profile->profession_type === 'valuer')
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">ESVARBON No.</span>
                        <span class="font-weight-bold text-dark">{{ $profile->esvarbon_registration_number ?: '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">NIESV Membership</span>
                        <span class="font-weight-bold text-dark">{{ $profile->niesv_membership ?: '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Practising licence</span>
                        <span class="font-weight-bold text-dark">{{ $profile->practising_licence_number ?: '—' }}</span>
                    </div>
                @endif
                @if($profile->firm_name)
                    <div class="d-flex justify-content-between py-1 small">
                        <span class="text-muted">Firm / CAC RC</span>
                        <span class="font-weight-bold text-dark text-right">{{ $profile->firm_name }} {{ $profile->firm_cac_rc_number ? '(' . $profile->firm_cac_rc_number . ')' : '' }}</span>
                    </div>
                @endif
            @endif

            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Legal name on KYC</span>
                <span class="font-weight-bold text-dark text-right">{{ $kyc?->legal_full_name ?: $applicant->name }}</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">ID Number</span>
                <span class="font-weight-bold text-dark">{{ $kyc?->id_number ?: '—' }}</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Bill Date</span>
                <span class="font-weight-bold text-dark">{{ $kyc?->bill_date?->format('j M Y') ?? '—' }}</span>
            </div>
        </div>

        <!-- Decision Card -->
        <div class="portal-card p-4">
            <h2 class="portal-heading font-weight-bold h6 mb-3">Decision</h2>

            @if($canApprove)
                <form method="POST" action="{{ route('admin.kyc.decision', $applicant) }}" id="kycDecisionForm">
                    @csrf
                    <label class="kyc-decision-card selected" data-radio-card>
                        <div class="pr-2">
                            <div class="font-weight-bold text-dark small">Approve {{ $isLevel2 ? 'Level 2' : 'Level 1' }}</div>
                            <div class="text-muted" style="font-size:0.78rem;">
                                {{ $isLevel2 ? 'Shows "Verified" on public profile and activates account.' : 'Completes Level 1 identity verification.' }}
                            </div>
                        </div>
                        <input type="radio" name="decision" value="approve" checked class="mt-1">
                    </label>

                    <label class="kyc-decision-card" data-radio-card>
                        <div class="pr-2">
                            <div class="font-weight-bold text-dark small">Request changes</div>
                            <div class="text-muted" style="font-size:0.78rem;">Applicant can re-upload clearer or updated documents.</div>
                        </div>
                        <input type="radio" name="decision" value="request_changes" class="mt-1">
                    </label>

                    <label class="kyc-decision-card" data-radio-card>
                        <div class="pr-2">
                            <div class="font-weight-bold text-dark small">Reject</div>
                            <div class="text-muted" style="font-size:0.78rem;">Reject application with reason recorded in audit log.</div>
                        </div>
                        <input type="radio" name="decision" value="reject" class="mt-1">
                    </label>

                    <div class="form-group mt-3">
                        <label for="audit_note" class="font-weight-bold small text-dark">Note for the audit log</label>
                        <textarea id="audit_note" name="audit_note" rows="3" class="form-control"
                                  style="border-radius:10px;font-size:0.86rem;"
                                  placeholder="e.g. Matches ID and regulator register.">{{ old('audit_note', $kyc?->reviewer_notes) }}</textarea>
                    </div>

                    <div class="p-3 mb-3 small" style="background:#EEF2FF;border-radius:10px;color:#1E3A8A;">
                        <i class="fas fa-info-circle mr-1"></i>
                        This decision notifies the user immediately and writes an entry to the audit log.
                    </div>

                    <button type="submit" class="btn btn-portal-primary btn-block py-2">Submit decision</button>
                </form>
            @else
                <p class="small text-muted mb-0">You have read-only access to KYC documents and cannot submit final verification decisions.</p>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var cards = document.querySelectorAll('[data-radio-card]');
        cards.forEach(function (card) {
            var input = card.querySelector('input[type="radio"]');
            if (!input) return;
            input.addEventListener('change', function () {
                cards.forEach(function (c) { c.classList.remove('selected'); });
                if (input.checked) card.classList.add('selected');
            });
        });
    })();
</script>
@endpush
