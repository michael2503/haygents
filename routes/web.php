<?php

use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\PropertyController;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminKycController;
use App\Http\Controllers\Admin\AdminOperationsController;
use App\Http\Controllers\Admin\AdminStaffController;
use App\Http\Controllers\Admin\AdminUsersController;

use App\Http\Middleware\EnsureAdminPortalPermission;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');
Route::post('/contact', [HomeController::class, 'submitContact'])->name('contact.submit');

Route::prefix('properties')->name('properties.')->group(function () {
    Route::get('/', [PropertyController::class, 'index'])->name('index');
    Route::get('/{property:slug}', [PropertyController::class, 'show'])->name('show');
    Route::post('/', [PropertyController::class, 'store'])->middleware('auth')->name('store');
});

Route::get('/agents', [DirectoryController::class, 'agents'])->name('agents.index');
Route::get('/companies', [DirectoryController::class, 'companies'])->name('companies.index');
Route::get('/professionals', [DirectoryController::class, 'professionals'])->name('professionals.index');
Route::get('/professionals/{professional:slug}', [DirectoryController::class, 'showProfessional'])->name('professionals.show');


// Route::get('/agents', [DirectoryController::class, 'agents'])->name('agents.index');
// Route::get('/companies', [DirectoryController::class, 'companies'])->name('companies.index');
// Route::get('/professionals', [DirectoryController::class, 'professionals'])->name('professionals.index');

Route::post('/favorites/toggle', [FavoriteController::class, 'toggle'])
    ->middleware('auth')
    ->name('favorites.toggle');

Route::post('/inspections', [InspectionController::class, 'store'])->name('inspections.store');

Route::get('/sitemap.xml', [HomeController::class, 'sitemap'])->name('sitemap');




/*
|--------------------------------------------------------------------------
| Super Admin & Staff Portal Routes (Bootstrap 4 Web Portal)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::get('/setup', [AdminAuthController::class, 'showSetup'])->name('setup');
    Route::post('/setup', [AdminAuthController::class, 'setup'])->name('setup.submit');

    Route::middleware(['auth', EnsureAdminPortalPermission::class])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/search', [AdminOperationsController::class, 'globalSearch'])->name('search');

        // Dashboard / Overview
        Route::get('/', [AdminDashboardController::class, 'index'])
            ->middleware(EnsureAdminPortalPermission::class . ':overview,view')
            ->name('dashboard');
        Route::get('/export-report', [AdminDashboardController::class, 'downloadReport'])
            ->middleware(EnsureAdminPortalPermission::class . ':overview,export')
            ->name('dashboard.export');

        // Users & Organisations (Strict: Staff blocked unless Super Admin explicitly grants users permission)
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [AdminUsersController::class, 'index'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,view')
                ->name('index');
            Route::get('/export', [AdminUsersController::class, 'export'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,export')
                ->name('export');
            Route::get('/{user}', [AdminUsersController::class, 'show'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,view')
                ->name('show');
            Route::put('/{user}', [AdminUsersController::class, 'update'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,create_edit')
                ->name('update');
            Route::post('/{user}/reassign-marketer', [AdminUsersController::class, 'reassignMarketer'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,create_edit')
                ->name('reassign');
            Route::post('/{user}/toggle-suspend', [AdminUsersController::class, 'toggleSuspend'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,create_edit')
                ->name('toggle-suspend');
            Route::post('/{user}/reset-2fa', [AdminUsersController::class, 'resetTwoFactor'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,create_edit')
                ->name('reset-2fa');
            Route::post('/{user}/notes', [AdminUsersController::class, 'storeNote'])
                ->middleware(EnsureAdminPortalPermission::class . ':users,create_edit')
                ->name('notes.store');
        });

        // KYC & Verification (Strict: Staff blocked unless Super Admin explicitly grants kyc permission)
        Route::prefix('kyc')->name('kyc.')->group(function () {
            Route::get('/', [AdminKycController::class, 'index'])
                ->middleware(EnsureAdminPortalPermission::class . ':kyc,view')
                ->name('index');
            Route::get('/export', [AdminKycController::class, 'export'])
                ->middleware(EnsureAdminPortalPermission::class . ':kyc,export')
                ->name('export');
            Route::get('/{user}', [AdminKycController::class, 'show'])
                ->middleware(EnsureAdminPortalPermission::class . ':kyc,view')
                ->name('show');
            Route::post('/{user}/assign-me', [AdminKycController::class, 'assignToMe'])
                ->middleware(EnsureAdminPortalPermission::class . ':kyc,create_edit')
                ->name('assign-me');
            Route::get('/{user}/document/{docKey}', [AdminKycController::class, 'streamDocument'])
                ->middleware(EnsureAdminPortalPermission::class . ':kyc,view')
                ->name('document');
            Route::post('/{user}/decision', [AdminKycController::class, 'submitDecision'])
                ->middleware(EnsureAdminPortalPermission::class . ':kyc,approve')
                ->name('decision');
        });

        // Staff & Roles
        Route::prefix('staff')->name('staff.')->group(function () {
            Route::get('/', [AdminStaffController::class, 'index'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,view')
                ->name('index');
            Route::get('/export', [AdminStaffController::class, 'export'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,export')
                ->name('export');
            Route::get('/create', [AdminStaffController::class, 'create'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,create_edit')
                ->name('create');
            Route::post('/', [AdminStaffController::class, 'store'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,create_edit')
                ->name('store');
            Route::get('/roles', [AdminStaffController::class, 'roles'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,view')
                ->name('roles');
            Route::post('/roles', [AdminStaffController::class, 'storeRole'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,create_edit')
                ->name('roles.store');
            Route::put('/roles/{role}/permissions', [AdminStaffController::class, 'updateRolePermissions'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,create_edit')
                ->name('roles.update');
            Route::get('/{staff}/edit', [AdminStaffController::class, 'edit'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,create_edit')
                ->name('edit');
            Route::put('/{staff}', [AdminStaffController::class, 'update'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,create_edit')
                ->name('update');
            Route::post('/{staff}/resend-invite', [AdminStaffController::class, 'resendInvite'])
                ->middleware(EnsureAdminPortalPermission::class . ':staff_roles,create_edit')
                ->name('resend-invite');
        });

        // Properties Operations
        Route::prefix('properties')->name('properties.')->group(function () {
            Route::get('/', [AdminOperationsController::class, 'properties'])
                ->middleware(EnsureAdminPortalPermission::class . ':properties,view')
                ->name('index');
            Route::post('/{property}/approve', [AdminOperationsController::class, 'approveProperty'])
                ->middleware(EnsureAdminPortalPermission::class . ':properties,approve')
                ->name('approve');
            Route::post('/{property}/reject', [AdminOperationsController::class, 'rejectProperty'])
                ->middleware(EnsureAdminPortalPermission::class . ':properties,approve')
                ->name('reject');
            Route::post('/{property}/toggle-pause', [AdminOperationsController::class, 'togglePauseProperty'])
                ->middleware(EnsureAdminPortalPermission::class . ':properties,override')
                ->name('toggle-pause');
        });

        // Requests Inbox
        Route::prefix('requests')->name('requests.')->group(function () {
            Route::get('/', [AdminOperationsController::class, 'requests'])
                ->middleware(EnsureAdminPortalPermission::class . ':requests,view')
                ->name('index');
            Route::post('/{propertyRequest}/status', [AdminOperationsController::class, 'updateRequestStatus'])
                ->middleware(EnsureAdminPortalPermission::class . ':requests,create_edit')
                ->name('status');
        });

        // Assignments
        Route::prefix('assignments')->name('assignments.')->group(function () {
            Route::get('/', [AdminOperationsController::class, 'assignments'])
                ->middleware(EnsureAdminPortalPermission::class . ':assignments,view')
                ->name('index');
            Route::post('/users/{user}', [AdminOperationsController::class, 'assignUserOfficer'])
                ->middleware(EnsureAdminPortalPermission::class . ':assignments,create_edit')
                ->name('user');
        });

        // Audit Log
        Route::get('/audit-log', [AdminOperationsController::class, 'auditLog'])
            ->middleware(EnsureAdminPortalPermission::class . ':audit_log,view')
            ->name('audit.index');
    });
});



require __DIR__."/auth.php";
