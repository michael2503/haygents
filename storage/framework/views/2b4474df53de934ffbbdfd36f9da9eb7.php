<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Sign in — AGENT Staff Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/admin-portal.css')); ?>">
</head>
<body class="portal-body bg-white">
<div class="container-fluid p-0 portal-login-wrapper">
    <div class="row no-gutters min-vh-100">
        <!-- Left Hero Brand Column -->
        <div class="col-lg-5 portal-login-hero">
            <div>
                <a href="<?php echo e(route('home')); ?>" class="d-inline-flex align-items-center text-white text-decoration-none">
                    <span class="d-inline-flex align-items-center justify-content-center rounded mr-2" style="width:32px;height:32px;background:rgba(255,255,255,0.18);">
                        <i class="fas fa-home" style="font-size:0.95rem;"></i>
                    </span>
                    <span class="portal-heading text-white font-weight-bold" style="font-size:1.35rem;letter-spacing:0.01em;">AGENT</span>
                </a>
            </div>

            <div class="my-5 my-lg-0">
                <h1 class="portal-heading text-white font-weight-bold mb-3" style="font-size:2.1rem;line-height:1.18;">AGENT staff portal</h1>
                <p class="mb-4" style="color:rgba(255,255,255,0.88);font-size:0.98rem;max-width:410px;line-height:1.55;">
                    For Super Admins and the operations, KYC, finance and support teams. You will only see the areas your role allows.
                </p>

                <ul class="list-unstyled portal-login-hero-checks mb-0">
                    <li>
                        <span class="check-circle"><i class="fas fa-check"></i></span>
                        <span>Review KYC and listings marketers approve</span>
                    </li>
                    <li>
                        <span class="check-circle"><i class="fas fa-check"></i></span>
                        <span>Manage users, marketers, valuers and surveyors</span>
                    </li>
                    <li>
                        <span class="check-circle"><i class="fas fa-check"></i></span>
                        <span>Check payments, payouts and disputes</span>
                    </li>
                </ul>
            </div>

            <div style="color:rgba(255,255,255,0.72);font-size:0.82rem;">
                Every sign-in and action is recorded in the audit log.
            </div>
        </div>

        <!-- Right Sign In Form Column -->
        <div class="col-lg-7 bg-white d-flex align-items-center justify-content-center p-4 p-md-5">
            <div class="portal-login-form-box">
                <h2 class="portal-heading font-weight-bold mb-2" style="font-size:1.55rem;">Sign in</h2>
                <p class="text-muted mb-4" style="font-size:0.88rem;line-height:1.45;">
                    Use your AGENT work email. Staff accounts are created by a Super Admin.
                </p>

                <?php if(session('status')): ?>
                    <div class="alert alert-success border-0 small mb-3" style="border-radius:10px;">
                        <?php echo e(session('status')); ?>

                    </div>
                <?php endif; ?>

                <?php if($errors->any()): ?>
                    <div class="alert alert-danger border-0 small mb-3" style="border-radius:10px;">
                        <?php echo e($errors->first()); ?>

                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(route('admin.login.submit')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="email" class="font-weight-semibold small text-dark">Work email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?php echo e(old('email')); ?>"
                            class="form-control portal-login-input"
                            placeholder="name@agent.ng"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <label for="password" class="font-weight-semibold small text-dark">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control portal-login-input"
                            placeholder="••••••••••••"
                            required
                        >
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="remember" name="remember" value="1" <?php echo e(old('remember') ? 'checked' : ''); ?>>
                            <label class="custom-control-label small text-muted" for="remember">Keep me signed in for 8 hours</label>
                        </div>
                        <a href="#forgotModal" data-toggle="modal" class="small font-weight-semibold" style="color:#2046E5;">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn btn-portal-primary btn-block py-2" style="height:46px;font-size:0.95rem;">
                        Sign in
                    </button>
                </form>

                <p class="text-muted mt-3 mb-0" style="font-size:0.8rem;">
                    Trouble signing in? Ask a Super Admin to reset your access.
                </p>

                <?php if($needsInitialSetup): ?>
                    <div class="mt-4 p-3 border rounded" style="border-radius:12px;background:#F8FAFC;">
                        <div class="font-weight-bold small text-dark mb-1">First-time portal setup</div>
                        <p class="text-muted small mb-2">No Super Admin account exists yet. Create the initial Super Admin account to manage staff and approvals.</p>
                        <a href="<?php echo e(route('admin.setup')); ?>" class="btn btn-sm btn-portal-outline">Create Super Admin account</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Forgot Password Guidance Modal -->
<div class="modal fade" id="forgotModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title portal-heading font-weight-bold">Reset staff password</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-muted small">
                For security, staff portal passwords can only be reset by an active Super Admin under <strong>Staff &amp; roles &rarr; Edit staff</strong>. Contact your Operations Lead or Super Admin to issue a new password.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-portal-primary btn-sm" data-dismiss="modal">Understood</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php /**PATH C:\Laravel\haygents\resources\views/admin/auth/login.blade.php ENDPATH**/ ?>