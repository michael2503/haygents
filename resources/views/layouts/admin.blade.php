@php
    $portalUser = auth()->user();
    $sidebarCounts = [
        'kyc' => \App\Models\UserKycVerification::whereIn('identity_status', ['submitted', 'resubmission_needed'])->count(),
        'properties' => \App\Models\Property::where('approval_status', 'pending')->count(),
        'requests' => \App\Models\PropertyRequest::whereIn('status', ['pending', 'in_review'])->count(),
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AGENT Staff Portal')</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-portal.css') }}">
</head>
<body class="portal-body">
<div class="portal-sidebar-backdrop" id="portalSidebarBackdrop"></div>

<div class="portal-shell">
    <!-- Sidebar Navigation -->
    <aside class="portal-sidebar" id="portalSidebar">
        <div class="portal-sidebar-brand">
            <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center text-decoration-none">
                <span class="d-inline-flex align-items-center justify-content-center rounded mr-2" style="width:28px;height:28px;background:#2046E5;color:#fff;font-weight:800;font-size:0.9rem;">
                    <i class="fas fa-home" style="font-size:0.75rem;"></i>
                </span>
                <span class="portal-heading font-weight-bold" style="font-size:1.1rem;color:#2046E5;">AGENT</span>
                <span class="badge badge-light ml-2 px-2 py-1" style="font-size:0.7rem;color:#4B5563;background:#F3F4F6;">Admin</span>
            </a>
            <button type="button" class="btn btn-sm btn-link text-muted d-lg-none p-0" id="portalSidebarClose" aria-label="Close navigation">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <nav class="pb-4">
            @if($portalUser->hasAdminPermission('overview', 'view'))
                <a href="{{ route('admin.dashboard') }}" class="portal-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span><i class="fas fa-th-large"></i>Overview</span>
                </a>
            @endif

            @if(
                $portalUser->hasAdminPermission('users', 'view') ||
                $portalUser->hasAdminPermission('kyc', 'view') ||
                $portalUser->hasAdminPermission('properties', 'view') ||
                $portalUser->hasAdminPermission('assignments', 'view') ||
                $portalUser->hasAdminPermission('requests', 'view')
            )
                <div class="portal-nav-section">Operations</div>
            @endif

            @if($portalUser->hasAdminPermission('users', 'view'))
                <a href="{{ route('admin.users.index') }}" class="portal-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <span><i class="fas fa-users"></i>Users &amp; organisations</span>
                </a>
            @endif

            @if($portalUser->hasAdminPermission('kyc', 'view'))
                <a href="{{ route('admin.kyc.index') }}" class="portal-nav-link {{ request()->routeIs('admin.kyc.*') ? 'active' : '' }}">
                    <span><i class="fas fa-user-check"></i>KYC &amp; verification</span>
                    @if($sidebarCounts['kyc'] > 0)
                        <span class="portal-nav-count">{{ $sidebarCounts['kyc'] }}</span>
                    @endif
                </a>
            @endif

            @if($portalUser->hasAdminPermission('properties', 'view'))
                <a href="{{ route('admin.properties.index') }}" class="portal-nav-link {{ request()->routeIs('admin.properties.*') ? 'active' : '' }}">
                    <span><i class="fas fa-building"></i>Properties</span>
                    @if($sidebarCounts['properties'] > 0)
                        <span class="portal-nav-count">{{ $sidebarCounts['properties'] }}</span>
                    @endif
                </a>
            @endif

            @if($portalUser->hasAdminPermission('assignments', 'view'))
                <a href="{{ route('admin.assignments.index') }}" class="portal-nav-link {{ request()->routeIs('admin.assignments.*') ? 'active' : '' }}">
                    <span><i class="fas fa-exchange-alt"></i>Assignments</span>
                </a>
            @endif

            @if($portalUser->hasAdminPermission('requests', 'view'))
                <a href="{{ route('admin.requests.index') }}" class="portal-nav-link {{ request()->routeIs('admin.requests.*') ? 'active' : '' }}">
                    <span><i class="fas fa-inbox"></i>Requests</span>
                    @if($sidebarCounts['requests'] > 0)
                        <span class="portal-nav-count">{{ $sidebarCounts['requests'] }}</span>
                    @endif
                </a>
            @endif

            @if($portalUser->hasAdminPermission('staff_roles', 'view') || $portalUser->hasAdminPermission('audit_log', 'view'))
                <div class="portal-nav-section">Platform</div>
            @endif

            @if($portalUser->hasAdminPermission('staff_roles', 'view'))
                <a href="{{ route('admin.staff.index') }}" class="portal-nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                    <span><i class="fas fa-user-shield"></i>Staff &amp; roles</span>
                </a>
            @endif

            @if($portalUser->hasAdminPermission('audit_log', 'view'))
                <a href="{{ route('admin.audit.index') }}" class="portal-nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">
                    <span><i class="fas fa-history"></i>Audit log</span>
                </a>
            @endif

            <div class="portal-nav-section">Marketplace</div>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="portal-nav-link">
                <span><i class="fas fa-external-link-alt"></i>Public website</span>
            </a>
        </nav>
    </aside>

    <!-- Main Content Column -->
    <div class="portal-main">
        <!-- Sticky Topbar -->
        <header class="portal-topbar">
            <div class="d-flex align-items-center flex-grow-1 mr-3">
                <button type="button" class="btn btn-light btn-sm mr-2 d-lg-none" id="portalSidebarOpen" aria-label="Open menu">
                    <i class="fas fa-bars"></i>
                </button>
                <form action="{{ route('admin.search') }}" method="GET" class="portal-search-box d-none d-sm-flex">
                    <i class="fas fa-search text-muted mr-2" style="font-size:0.82rem;"></i>
                    <input type="text" name="q" value="{{ request('search') ?? request('q') }}" placeholder="Search users, properties or references">
                </form>
            </div>

            <div class="d-flex align-items-center">
                <span class="portal-role-pill mr-2 d-none d-md-inline-flex">
                    <i class="fas fa-shield-alt mr-1"></i> {{ $portalUser->adminRoleName() }}
                </span>

                <div class="dropdown mr-2">
                    <button class="btn btn-light rounded-circle d-inline-flex align-items-center justify-content-center position-relative"
                            type="button" data-toggle="dropdown" aria-expanded="false" style="width:36px;height:36px;background:#F3F4F6;">
                        <i class="far fa-bell text-dark"></i>
                        @if(($sidebarCounts['kyc'] + $sidebarCounts['properties'] + $sidebarCounts['requests']) > 0)
                            <span class="position-absolute bg-danger rounded-circle" style="width:8px;height:8px;top:6px;right:7px;"></span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm border" style="width:280px;border-radius:12px;">
                        <div class="dropdown-header font-weight-bold text-dark">Pending Queues</div>
                        @if($portalUser->hasAdminPermission('kyc', 'view'))
                            <a class="dropdown-item d-flex justify-content-between align-items-center py-2" href="{{ route('admin.kyc.index') }}">
                                <span>KYC submissions</span>
                                <span class="badge badge-primary badge-pill">{{ $sidebarCounts['kyc'] }}</span>
                            </a>
                        @endif
                        @if($portalUser->hasAdminPermission('properties', 'view'))
                            <a class="dropdown-item d-flex justify-content-between align-items-center py-2" href="{{ route('admin.properties.index', ['status' => 'pending']) }}">
                                <span>Listings awaiting approval</span>
                                <span class="badge badge-primary badge-pill">{{ $sidebarCounts['properties'] }}</span>
                            </a>
                        @endif
                        @if($portalUser->hasAdminPermission('requests', 'view'))
                            <a class="dropdown-item d-flex justify-content-between align-items-center py-2" href="{{ route('admin.requests.index') }}">
                                <span>Open property requests</span>
                                <span class="badge badge-primary badge-pill">{{ $sidebarCounts['requests'] }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        <span class="portal-avatar mr-2">{{ $portalUser->initials() }}</span>
                        <span class="d-none d-md-block text-left mr-1" style="line-height:1.2;">
                            <span class="d-block font-weight-bold text-dark" style="font-size:0.84rem;">{{ $portalUser->name }}</span>
                            <span class="d-block text-muted" style="font-size:0.74rem;">{{ $portalUser->team_area ?: ($portalUser->state ?: 'Operations HQ') }}</span>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm border" style="border-radius:12px;">
                        <div class="dropdown-header">
                            <div class="font-weight-bold text-dark">{{ $portalUser->name }}</div>
                            <small class="text-muted">{{ $portalUser->email }}</small>
                        </div>
                        <div class="dropdown-divider"></div>
                        @if($portalUser->hasAdminPermission('staff_roles', 'create_edit'))
                            <a class="dropdown-item" href="{{ route('admin.staff.edit', $portalUser) }}">
                                <i class="fas fa-user-cog mr-2 text-muted"></i>My staff profile
                            </a>
                        @endif
                        <form action="{{ route('admin.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="fas fa-sign-out-alt mr-2"></i>Sign out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="portal-content">
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-radius:12px;">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('status') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-radius:12px;">
                    <div class="font-weight-bold mb-1"><i class="fas fa-exclamation-circle mr-2"></i>Please check the form</div>
                    <ul class="mb-0 pl-3 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        var sidebar = document.getElementById('portalSidebar');
        var backdrop = document.getElementById('portalSidebarBackdrop');
        var openBtn = document.getElementById('portalSidebarOpen');
        var closeBtn = document.getElementById('portalSidebarClose');

        function toggleDrawer(show) {
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('open', show);
            backdrop.classList.toggle('open', show);
        }

        if (openBtn) openBtn.addEventListener('click', function () { toggleDrawer(true); });
        if (closeBtn) closeBtn.addEventListener('click', function () { toggleDrawer(false); });
        if (backdrop) backdrop.addEventListener('click', function () { toggleDrawer(false); });
    })();
</script>
@stack('scripts')
</body>
</html>
