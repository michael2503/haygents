@extends('layouts.admin')

@section('title', 'Properties — AGENT Staff Portal')

@section('content')
@php
    $viewer = auth()->user();
    $canApprove = $viewer->hasAdminPermission('properties', 'approve');
    $canOverride = $viewer->hasAdminPermission('properties', 'override');
@endphp

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3">
    <div class="mb-2 mb-md-0">
        <h1 class="portal-heading font-weight-bold h3 mb-1">Properties</h1>
        <p class="text-muted mb-0">Review submitted listings, assign account officers, approve for marketplace publication, or pause inventory.</p>
    </div>
</div>

<div class="portal-tabs mb-3">
    @foreach(['all' => 'All', 'pending' => 'Pending review', 'approved' => 'Live', 'rejected' => 'Changes required', 'paused' => 'Paused'] as $key => $label)
        <a href="{{ route('admin.properties.index', ['status' => $key, 'search' => request('search')]) }}"
           class="portal-tab {{ $status === $key ? 'active' : '' }}">
            <span>{{ $label }}</span>
            <span class="portal-tab-count">{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('admin.properties.index') }}" class="mb-3">
    <input type="hidden" name="status" value="{{ $status }}">
    <div class="input-group input-group-sm" style="width:320px;max-width:100%;">
        <div class="input-group-prepend">
            <span class="input-group-text bg-white border-right-0 text-muted" style="border-radius:9999px 0 0 9999px;">
                <i class="fas fa-search"></i>
            </span>
        </div>
        <input type="text" name="search" value="{{ request('search') }}" class="form-control border-left-0"
               placeholder="Search title, city, state or owner" style="border-radius:0 9999px 9999px 0;height:34px;">
    </div>
</form>

<div class="portal-card">
    <div class="table-responsive">
        <table class="table portal-table mb-0">
            <thead>
            <tr>
                <th>Property</th>
                <th>Owner / Agent</th>
                <th>Marketer</th>
                <th>Price</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($properties as $property)
                <tr>
                    <td>
                        <div class="font-weight-bold text-dark">{{ $property->title }}</div>
                        <div class="small text-muted">{{ $property->ref_code }} &middot; {{ ucfirst($property->purpose) }} &middot; {{ $property->city }}, {{ $property->state }}</div>
                    </td>
                    <td>{{ $property->owner?->name ?? '—' }}</td>
                    <td>{{ $property->accountOfficer?->name ?? 'Unassigned' }}</td>
                    <td class="font-weight-bold">{{ $property->formatted_price }}</td>
                    <td>
                        @if($property->is_paused)
                            <span class="portal-badge badge-soft-muted">Paused</span>
                        @elseif($property->is_approved && $property->approval_status === 'approved')
                            <span class="portal-badge badge-soft-success">Live</span>
                        @elseif($property->approval_status === 'rejected')
                            <span class="portal-badge badge-soft-danger">Rejected</span>
                        @else
                            <span class="portal-badge badge-soft-warning">Pending</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <div class="d-inline-flex align-items-center" style="gap:6px;">
                            @if($canApprove && $property->approval_status !== 'approved')
                                <form method="POST" action="{{ route('admin.properties.approve', $property) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-portal-primary btn-sm">Approve</button>
                                </form>
                                <button type="button" class="btn btn-portal-danger-soft btn-sm" data-toggle="modal" data-target="#rejectProp{{ $property->id }}">
                                    Reject
                                </button>
                            @endif
                            @if($canOverride)
                                <form method="POST" action="{{ route('admin.properties.toggle-pause', $property) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-portal-soft btn-sm">{{ $property->is_paused ? 'Resume' : 'Pause' }}</button>
                                </form>
                            @endif
                        </div>

                        @if($canApprove && $property->approval_status !== 'approved')
                            <div class="modal fade text-left" id="rejectProp{{ $property->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <form method="POST" action="{{ route('admin.properties.reject', $property) }}" class="modal-content border-0 shadow" style="border-radius:14px;">
                                        @csrf
                                        <div class="modal-header">
                                            <h5 class="modal-title portal-heading font-weight-bold">Reject {{ $property->ref_code }}</h5>
                                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <label class="small font-weight-bold">Reason</label>
                                            <textarea name="rejection_reason" rows="3" class="form-control" required placeholder="Explain what needs to be fixed..."></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-portal-soft" data-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-portal-danger-soft">Reject property</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-5">No properties found in this view.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-top">
        {{ $properties->onEachSide(1)->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
