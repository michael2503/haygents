@extends('layouts.admin')

@section('title', 'Property Requests — AGENT Staff Portal')

@section('content')
@php $canEdit = auth()->user()->hasAdminPermission('requests', 'create_edit'); @endphp

<div class="mb-3">
    <h1 class="portal-heading font-weight-bold h3 mb-1">Property requests</h1>
    <p class="text-muted mb-0">Incoming purchase, rent, lease, shortlet, and inspection requests routed to admin and account officers.</p>
</div>

<div class="portal-tabs mb-3">
    @foreach(['all' => 'All', 'pending' => 'Pending', 'in_review' => 'In review', 'contacted' => 'Contacted', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label)
        <a href="{{ route('admin.requests.index', ['status' => $key]) }}" class="portal-tab {{ $status === $key ? 'active' : '' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="portal-card">
    <div class="table-responsive">
        <table class="table portal-table mb-0">
            <thead>
            <tr>
                <th>Reference</th>
                <th>Requester</th>
                <th>Property</th>
                <th>Account Officer</th>
                <th>Status</th>
                <th class="text-right">Update</th>
            </tr>
            </thead>
            <tbody>
            @forelse($requests as $req)
                <tr>
                    <td class="font-weight-bold text-dark">
                        {{ $req->reference }}
                        <div class="small text-muted">{{ ucfirst($req->request_type) }}</div>
                    </td>
                    <td>
                        <div class="font-weight-semibold">{{ $req->full_name }}</div>
                        <div class="small text-muted">{{ $req->email }} &middot; {{ $req->phone }}</div>
                    </td>
                    <td>{{ $req->property?->title ?? '—' }}</td>
                    <td>{{ $req->accountOfficer?->name ?? 'Admin queue' }}</td>
                    <td><span class="portal-badge badge-soft-primary">{{ ucfirst(str_replace('_', ' ', $req->status)) }}</span></td>
                    <td class="text-right">
                        @if($canEdit)
                            <form method="POST" action="{{ route('admin.requests.status', $req) }}" class="form-inline justify-content-end" style="gap:6px;">
                                @csrf
                                <select name="status" class="custom-select custom-select-sm portal-filter-select">
                                    @foreach(['pending', 'in_review', 'contacted', 'completed', 'cancelled'] as $st)
                                        <option value="{{ $st }}" {{ $req->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-portal-soft btn-sm">Save</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-5">No property requests found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-top">
        {{ $requests->onEachSide(1)->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
