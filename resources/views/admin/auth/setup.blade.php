<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Initial Super Admin Setup — AGENT Staff Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-portal.css') }}">
</head>
<body class="portal-body d-flex align-items-center justify-content-center py-5">
<div class="container" style="max-width:520px;">
    <div class="portal-card p-4 p-md-5">
        <div class="d-flex align-items-center mb-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded mr-2" style="width:32px;height:32px;background:#2046E5;color:#fff;">
                <i class="fas fa-shield-alt"></i>
            </span>
            <span class="portal-heading font-weight-bold h5 mb-0" style="color:#2046E5;">AGENT Staff Portal</span>
        </div>

        <h1 class="portal-heading font-weight-bold h4 mb-2">Initialize Super Admin</h1>
        <p class="text-muted small mb-4">This one-time setup creates the primary Super Admin account. Once created, this setup page is permanently locked.</p>

        @if($errors->any())
            <div class="alert alert-danger border-0 small" style="border-radius:10px;">
                <ul class="mb-0 pl-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.setup.submit') }}">
            @csrf
            <div class="form-group">
                <label class="small font-weight-bold">Full name</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control portal-login-input" placeholder="e.g. Ngozi Obi" required>
            </div>
            <div class="form-group">
                <label class="small font-weight-bold">Work email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control portal-login-input" placeholder="ngozi.obi@agent.ng" required>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label class="small font-weight-bold">Phone number</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="form-control portal-login-input" placeholder="8031124590" required>
                </div>
                <div class="form-group col-md-6">
                    <label class="small font-weight-bold">Team or office</label>
                    <input type="text" name="team_area" value="{{ old('team_area', 'Operations HQ, Lagos') }}" class="form-control portal-login-input">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label class="small font-weight-bold">Password (min 8 chars)</label>
                    <input type="password" name="password" class="form-control portal-login-input" required>
                </div>
                <div class="form-group col-md-6">
                    <label class="small font-weight-bold">Confirm password</label>
                    <input type="password" name="password_confirmation" class="form-control portal-login-input" required>
                </div>
            </div>

            <button type="submit" class="btn btn-portal-primary btn-block py-2 mt-2" style="height:46px;">
                Create Super Admin &amp; Sign in
            </button>
        </form>
        <div class="text-center mt-3">
            <a href="{{ route('admin.login') }}" class="small text-muted">Back to Sign in</a>
        </div>
    </div>
</div>
</body>
</html>
