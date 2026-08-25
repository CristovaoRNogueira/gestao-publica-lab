<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Tenancy\TenantController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'register']);

    Route::get('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->name('password.update');
});

// Public global route (no auth required to view)
Route::get('invites/{token}', [\App\Modules\Tenancy\Http\Controllers\AcceptInvitationController::class, 'show'])->name('invites.show');
Route::get('join/{token}', [\App\Modules\Tenancy\Http\Controllers\PublicJoinLinkController::class, 'show'])->name('join-links.public.show');
Route::post('join/{token}', [\App\Modules\Tenancy\Http\Controllers\PublicJoinLinkController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('join-links.public.store');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pending-approval', \App\Http\Controllers\PendingApprovalController::class)->name('pending-approval');
    Route::get('/access-denied', function () {
        return Inertia::render('AccessDenied');
    })->name('access-denied');
    Route::get('onboarding', [TenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenant/select', [TenantController::class, 'select'])->name('tenant.select');
    Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');

    // Public global routes (but require auth)
    Route::post('invites/{token}', [\App\Modules\Tenancy\Http\Controllers\AcceptInvitationController::class, 'accept'])->name('invites.accept');

    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::middleware(['auth'])->prefix('platform')->name('platform.')->group(function () {
        Route::get('tenants', [\App\Modules\Platform\Http\Controllers\PlatformTenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/{tenant}', [\App\Modules\Platform\Http\Controllers\PlatformTenantController::class, 'show'])->name('tenants.show');
        Route::patch('tenants/{tenant}/status', [\App\Modules\Platform\Http\Controllers\PlatformTenantController::class, 'updateStatus'])->name('tenants.status.update');
        Route::patch('tenants/{tenant}', [\App\Modules\Platform\Http\Controllers\PlatformTenantController::class, 'update'])->name('tenants.update');

        Route::get('users', [\App\Modules\Platform\Http\Controllers\PlatformUserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [\App\Modules\Platform\Http\Controllers\PlatformUserController::class, 'show'])->name('users.show');
        Route::patch('memberships/{membership}/status', [\App\Modules\Platform\Http\Controllers\PlatformUserController::class, 'updateMembershipStatus'])->name('memberships.status.update');
    });

    // Tenant-scoped routes
    Route::middleware(['auth', \App\Modules\Tenancy\Middleware\ResolveTenant::class])->group(function () {        // Invitations
        Route::get('invitations', [\App\Modules\Tenancy\Http\Controllers\InvitationController::class, 'index'])->name('invitations.index');
        Route::get('invitations/create', [\App\Modules\Tenancy\Http\Controllers\InvitationController::class, 'create'])->name('invitations.create');
        Route::post('invitations', [\App\Modules\Tenancy\Http\Controllers\InvitationController::class, 'store'])->name('invitations.store');
        Route::post('invitations/{invitation}/resend', [\App\Modules\Tenancy\Http\Controllers\InvitationController::class, 'resend'])->name('invitations.resend');
        Route::patch('invitations/{invitation}/revoke', [\App\Modules\Tenancy\Http\Controllers\InvitationController::class, 'revoke'])->name('invitations.revoke');
        Route::delete('invitations/{invitation}', [\App\Modules\Tenancy\Http\Controllers\InvitationController::class, 'destroy'])->name('invitations.destroy');

        // Join Links
        Route::get('join-links', [\App\Modules\Tenancy\Http\Controllers\TenantJoinLinkController::class, 'index'])->name('join-links.index');
        Route::post('join-links', [\App\Modules\Tenancy\Http\Controllers\TenantJoinLinkController::class, 'store'])->name('join-links.store');
        Route::patch('join-links/{join_link}/revoke', [\App\Modules\Tenancy\Http\Controllers\TenantJoinLinkController::class, 'revoke'])->name('join-links.revoke');
        Route::delete('join-links/{join_link}', [\App\Modules\Tenancy\Http\Controllers\TenantJoinLinkController::class, 'destroy'])->name('join-links.destroy');

        Route::get('/settings/organization', [\App\Modules\Tenancy\Http\Controllers\TenantSettingsController::class, 'edit'])->name('organization.settings.edit');
        Route::patch('/settings/organization', [\App\Modules\Tenancy\Http\Controllers\TenantSettingsController::class, 'update'])->name('organization.settings.update');
        Route::post('/settings/organization/logo', [\App\Modules\Tenancy\Http\Controllers\TenantSettingsController::class, 'updateLogo'])->name('organization.settings.logo.update');
        Route::delete('/settings/organization/logo', [\App\Modules\Tenancy\Http\Controllers\TenantSettingsController::class, 'destroyLogo'])->name('organization.settings.logo.destroy');
    });

    Route::middleware(['auth', \App\Modules\Tenancy\Middleware\ResolveTenant::class])->group(function () {
        Route::post('actions/{action}/attachments', [\App\Modules\Operations\Http\Controllers\ActionAttachmentController::class, 'store'])->name('actions.attachments.store');
        Route::get('actions/{action}/attachments/{attachment}/download', [\App\Modules\Operations\Http\Controllers\ActionAttachmentController::class, 'download'])->name('actions.attachments.download');
        Route::get('actions/{action}/attachments/{attachment}/view', [\App\Modules\Operations\Http\Controllers\ActionAttachmentController::class, 'view'])->name('actions.attachments.view');
        Route::patch('actions/{action}/status', [\App\Modules\Operations\Http\Controllers\ActionController::class, 'updateStatus'])->name('actions.status');
        Route::resource('actions', \App\Modules\Operations\Http\Controllers\ActionController::class);

        Route::get('/calendar', [\App\Modules\Operations\Http\Controllers\CalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/events', [\App\Modules\Operations\Http\Controllers\CalendarController::class, 'events'])->name('calendar.events');
        Route::post('/processes/{process}/documents', [\App\Modules\Operations\Http\Controllers\ProcessDocumentController::class, 'store'])->name('processes.documents.store');
        Route::get('/processes/{process}/documents/{document}', [\App\Modules\Operations\Http\Controllers\ProcessDocumentController::class, 'download'])->name('processes.documents.download');

        Route::post('/processes/{process}/tramitar', [\App\Modules\Operations\Http\Controllers\ProcessController::class, 'tramitar'])->name('processes.tramitar');
        Route::post('/processes/{process}/concluir', [\App\Modules\Operations\Http\Controllers\ProcessController::class, 'concluir'])->name('processes.concluir');
        Route::resource('processes', \App\Modules\Operations\Http\Controllers\ProcessController::class)->except(['destroy', 'edit']);

        Route::resource('organization-units', \App\Modules\Tenancy\Http\Controllers\OrganizationUnitController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::resource('memberships', \App\Modules\Tenancy\Http\Controllers\MembershipController::class)
            ->only(['index', 'edit', 'destroy']);

        Route::post('memberships/manual', [\App\Modules\Tenancy\Http\Controllers\MembershipController::class, 'storeManual'])
            ->name('memberships.manual');

        Route::post('memberships/{membership}/reset-password-link', [\App\Modules\Tenancy\Http\Controllers\MembershipController::class, 'generatePasswordResetLink'])
            ->name('memberships.reset-password-link');
        Route::patch('memberships/{membership}/activate', [\App\Modules\Tenancy\Http\Controllers\MembershipController::class, 'activate'])
            ->name('memberships.activate');

        Route::patch('memberships/{membership}/deactivate', [\App\Modules\Tenancy\Http\Controllers\MembershipController::class, 'deactivate'])
            ->name('memberships.deactivate');

        Route::patch('memberships/{membership}/approve', [\App\Modules\Tenancy\Http\Controllers\MembershipController::class, 'approve'])
            ->name('memberships.approve');

        Route::patch('memberships/{membership}/reject', [\App\Modules\Tenancy\Http\Controllers\MembershipController::class, 'reject'])
            ->name('memberships.reject');

        Route::post('memberships/{membership}/roles', [\App\Modules\Tenancy\Http\Controllers\MembershipRoleController::class, 'store'])
            ->name('memberships.roles.store');

        Route::delete('memberships/{membership}/roles/{role}', [\App\Modules\Tenancy\Http\Controllers\MembershipRoleController::class, 'destroy'])
            ->name('memberships.roles.destroy')->scopeBindings();
        Route::resource('roles', \App\Modules\Tenancy\Http\Controllers\RoleController::class)
            ->only(['index', 'create', 'show', 'edit', 'store', 'update', 'destroy']);

        Route::get('roles/{role}/permissions', [\App\Modules\Tenancy\Http\Controllers\RolePermissionController::class, 'index'])
            ->name('roles.permissions.index');

        Route::post('roles/{role}/permissions', [\App\Modules\Tenancy\Http\Controllers\RolePermissionController::class, 'store'])
            ->name('roles.permissions.store');

        Route::delete('roles/{role}/permissions/{permission}', [\App\Modules\Tenancy\Http\Controllers\RolePermissionController::class, 'destroy'])
            ->name('roles.permissions.destroy');
    });
});
