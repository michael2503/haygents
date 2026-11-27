@extends('layouts.admin')

@section('title', 'Access Restricted — AGENT Staff Portal')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-7 col-lg-5">
        <div class="portal-card p-4 p-md-5 text-center">
            <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle"
                 style="width:60px;height:60px;background:#FEF2F2;color:#DC2626;font-size:1.35rem;">
                <i class="fas fa-lock"></i>
            </div>
            <h1 class="portal-heading font-weight-bold h4 mb-2">Access restricted</h1>
            <p class="text-muted mb-4">
                {{ $message ?? 'You do not have permission to open this area. Only staff explicitly permitted by a Super Admin can access restricted pages such as Users or KYC.' }}
            </p>
            <div class="d-flex justify-content-center flex-wrap" style="gap:10px;">
                @if(auth()->user()?->hasAdminPermission('overview', 'view'))
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-portal-primary">Back to Overview</a>
                @elseif(auth()->user()?->hasAdminPermission('properties', 'view'))
                    <a href="{{ route('admin.properties.index') }}" class="btn btn-portal-primary">Go to Properties</a>
                @else
                    <a href="{{ route('home') }}" class="btn btn-portal-soft">Marketplace Home</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
