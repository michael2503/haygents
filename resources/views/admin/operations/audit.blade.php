@extends('layouts.admin')

@section('title', 'Audit log — AGENT Staff Portal')

@section('content')
<div class="mb-3">
    <h1 class="portal-heading font-weight-bold h3 mb-1">Audit log</h1>
    <p class="text-muted mb-0">Immutable activity log of staff sign-ins, permission changes, KYC decisions, and property approvals.</p>
</div>

<form method="GET" action="{{ route('admin.audit.index') }}" class="mb-3">
    <div class="d-flex flex-wrap" style="gap:8px;">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="max-width:260px;border-radius:9999px;" placeholder="Filter description...">
        <select name="area" class="custom-select custom-select-sm portal-filter-select w-auto" onchange="this.form.submit()">
            <option value="">Area: All</option>
            @foreach(\App\Models\AdminRole::PERMISSION_AREAS as $key => $meta)
                <option value="{{ $key }}" {{ request('area') === $key ? 'selected' : '' }}>{{ $meta['label'] }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-portal-soft btn-sm">Filter</button>
    </div>
</form>

<div class="portal-card">
    <div class="table-responsive">
        <table class="table portal-table mb-0">
            <thead>
            <tr>
                <th>Time</th>
                <th>Actor</th>
                <th>Area</th>
                <th>Action</th>
                <th>Description</th>
                <th>IP</th>
            </tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-muted small">{{ $log->created_at?->format('j M Y, g:i A') }}</td>
                    <td class="font-weight-semibold">{{ $log->actor?->name ?? 'System' }}</td>
                    <td><span class="portal-badge badge-soft-muted">{{ ucfirst(str_replace('_', ' ', $log->area)) }}</span></td>
                    <td class="small text-dark">{{ $log->action }}</td>
                    <td class="small text-dark">{{ $log->description }}</td>
                    <td class="small text-muted">{{ $log->ip_address ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-5">No audit log records yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-top">
        {{ $logs->onEachSide(1)->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
