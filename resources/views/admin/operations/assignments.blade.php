@extends('layouts.admin')

@section('title', 'Assignments — AGENT Staff Portal')

@section('content')
@php $canAssign = auth()->user()->hasAdminPermission('assignments', 'create_edit'); @endphp

<div class="mb-4">
    <h1 class="portal-heading font-weight-bold h3 mb-1">Assignments &amp; marketer workload</h1>
    <p class="text-muted mb-0">Monitor staff workload and assign unallocated marketplace accounts to an account officer.</p>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="portal-card h-100">
            <div class="px-4 py-3 border-bottom">
                <h2 class="portal-heading font-weight-bold h6 mb-0">Staff workload overview</h2>
            </div>
            <div class="table-responsive">
                <table class="table portal-table mb-0">
                    <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Clients</th>
                        <th>Properties</th>
                        <th>Requests</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($marketers as $item)
                        <tr>
                            <td>
                                <div class="font-weight-bold">{{ $item['staff']->name }}</div>
                                <div class="small text-muted">{{ ucfirst((string) $item['staff']->staff_role) }} &middot; {{ $item['staff']->team_area ?: $item['staff']->state }}</div>
                            </td>
                            <td class="font-weight-bold">{{ $item['clients_count'] }}</td>
                            <td>{{ $item['properties_count'] }}</td>
                            <td>{{ $item['requests_count'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No active staff available.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="portal-card h-100">
            <div class="px-4 py-3 border-bottom">
                <h2 class="portal-heading font-weight-bold h6 mb-0">Unassigned user accounts</h2>
            </div>
            <div class="table-responsive">
                <table class="table portal-table mb-0">
                    <thead>
                    <tr>
                        <th>Account</th>
                        <th>Area</th>
                        <th>Assign officer</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($unassignedUsers as $u)
                        <tr>
                            <td>
                                <div class="font-weight-bold">{{ $u->name }}</div>
                                <div class="small text-muted">{{ ucfirst(str_replace('-', ' ', $u->account_type)) }}</div>
                            </td>
                            <td class="small text-muted">{{ trim(($u->lga ?: '') . ', ' . ($u->state ?: ''), ', ') ?: '—' }}</td>
                            <td>
                                @if($canAssign)
                                    <form method="POST" action="{{ route('admin.assignments.user', $u) }}" class="form-inline" style="gap:6px;">
                                        @csrf
                                        <select name="account_officer_id" class="custom-select custom-select-sm portal-filter-select" required>
                                            <option value="">Select staff...</option>
                                            @foreach($allStaff as $st)
                                                <option value="{{ $st->id }}">{{ $st->name }} ({{ ucfirst((string) $st->staff_role) }})</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-portal-primary btn-sm">Assign</button>
                                    </form>
                                @else
                                    <span class="small text-muted">Read only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Every marketplace account has an assigned officer.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
