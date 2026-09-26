<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ARTA\ARTAController;
use App\Http\Controllers\Assignment\AssignmentController;
use App\Http\Controllers\Audit\AuditController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\ImpersonationController;
use App\Http\Controllers\Evaluation\EvaluationController;
use App\Http\Controllers\Evaluation\EvaluationTemplateController;
use App\Http\Controllers\FeatureCatalogController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Legal\AdminLegalController;
use App\Http\Controllers\Legal\ConsentController;
use App\Http\Controllers\Legal\PublicLegalController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Office\OfficeController;
use App\Http\Controllers\Office\OfficeScheduleController;
use App\Http\Controllers\Office\OfficeStaffController;
use App\Http\Controllers\Report\PerformanceReportController;
use App\Http\Controllers\Report\ReportController;
use App\Http\Controllers\Service\ServiceController;
use App\Http\Controllers\SystemAdmin\UserController as AdminUserController;
use App\Http\Controllers\Ticket\CommentController;
use App\Http\Controllers\Ticket\TicketController;
use App\Http\Controllers\Settings\SystemSettingController;
use App\Http\Controllers\Transfer\TransferController;
use App\Http\Controllers\User\UserController;
use App\Http\Middleware\CheckAccountStatus;

/*
|--------------------------------------------------------------------------
| USM Agapay API Routes
|--------------------------------------------------------------------------
|
| All routes are prefixed with /api (see bootstrap/app.php).
| Authentication uses Laravel Sanctum token-based auth.
|
*/

// ── Authentication (public) ──────────────────────────────────────────────
Route::prefix('auth')->middleware('throttle:auth-limited')->group(function () {
    // Google OAuth — Step 1: get the redirect URL
    Route::get('google/redirect', [GoogleController::class, 'redirect']);
    // Google OAuth — Step 2: Google calls this after consent
    Route::get('google/callback', [GoogleController::class, 'callback']);
    // Google OAuth — Step 3: SPA exchanges one-time code for Sanctum token
    Route::post('token', [AuthController::class, 'issueToken']);
    // Local Auth — standard email/password login
    Route::post('login', [AuthController::class, 'login']);
    // Local QA only — creates demo users and issues a Sanctum token.
    Route::post('demo', [AuthController::class, 'demo']);
});

// ── System Admin login (public, non-Google) ──────────────────────────────
// Dedicated authentication path restricted to the `system_admin` Spatie role.
// Rate limited at least as strictly as the public auth group: per-email+IP
// lockout (`throttle:login`) on top of the per-IP limit (`auth-limited`).
Route::post('admin/login', [AdminAuthController::class, 'login'])
    ->middleware(['throttle:auth-limited', 'throttle:login']);

// ── Health (public basic check) ──────────────────────────────────────────
// Lightweight liveness probe for load balancers / monitoring agents.
Route::get('health', fn () => response()->json(['status' => 'ok']));

// ── Public site settings ─────────────────────────────────────────
Route::get('site', [\App\Http\Controllers\Settings\SiteSettingController::class, 'show'])
    ->middleware('throttle:public-limited');

// ── Public legal document routes ────────────────────────────────────────
Route::prefix('legal')->middleware('throttle:public-limited')->group(function () {
    Route::get('{type}', [PublicLegalController::class, 'show'])
        ->whereIn('type', ['terms', 'privacy', 'cookie']);
});

// ── Protected routes (requires valid Sanctum token) ──────────────────────
// Auth + legal document endpoints are reachable by any authenticated user —
// there is no consent gate anymore, so no special handling is needed.
Route::middleware(['auth:sanctum', CheckAccountStatus::class, 'session.active', 'throttle:api-general'])->group(function () {
    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me', [AuthController::class, 'updateProfile'])
            ->middleware('permission:profile.edit');
        Route::post('me/avatar', [AuthController::class, 'updateAvatar'])
            ->middleware(['permission:profile.edit', 'throttle:api-uploads', 'secure.upload']);

        // End impersonation — must be reachable by the impersonated user,
        // so it is NOT gated on users.impersonate.
        Route::post('impersonation/stop', [ImpersonationController::class, 'stop']);

        // Idle-session "pulse" — refreshes last_used_at on real user activity.
        // Lives here (pre-consent) so the SPA can keep a session alive before
        // and after accepting terms/privacy.
        Route::post('pulse', [AuthController::class, 'pulse']);
    });

    // Feature catalog (any authenticated user — powers nav hiding + maintenance notices)
    Route::get('features', [FeatureCatalogController::class, 'index']);

    // Legal consent records (informational — the signup consent gate no longer exists).
    Route::prefix('legal')->group(function () {
        Route::get('consent/status', [ConsentController::class, 'status'])
            ->middleware('permission:consent.view');
        Route::post('consent/accept', [ConsentController::class, 'accept'])
            ->middleware('permission:consent.accept');
    });
});

// ── Protected routes (requires valid Sanctum token) ──────────────────────
Route::middleware(['auth:sanctum', CheckAccountStatus::class, 'session.active', 'throttle:api-general', 'feature.enabled'])->group(function () {
    // Tickets
    Route::post('tickets/{ticket}/open', [TicketController::class, 'open'])
        ->middleware('permission:tickets.open');
    Route::post('tickets/{ticket}/accept', [TicketController::class, 'accept'])
        ->middleware('permission:tickets.open');
    Route::post('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])
        ->middleware('permission:tickets.resolve');
    Route::get('tickets/{ticket}/transfers', [TransferController::class, 'history'])
        ->middleware(['permission:tickets.view', 'permission:tickets.details']);
    Route::post('tickets/{ticket}/cancel', [TicketController::class, 'cancel'])
        ->middleware('permission:tickets.cancel');
    Route::get('tickets/{ticket}/comments', [CommentController::class, 'index'])
        ->middleware('permission:tickets.comment');
    Route::post('tickets/{ticket}/comments/{comment}/delivered', [CommentController::class, 'markDelivered'])
        ->middleware('permission:tickets.comment');
    Route::post('tickets/{ticket}/comments/{comment}/seen', [CommentController::class, 'markSeen'])
        ->middleware('permission:tickets.comment');
    Route::get('tickets/{ticket}/comments/{comment}/seen-by', [CommentController::class, 'seenBy'])
        ->middleware('permission:tickets.comment');
    Route::post('tickets/{ticket}/comments', [TicketController::class, 'comment'])
        ->middleware(['permission:tickets.comment', 'throttle:api-comments']);
    Route::post('tickets/{ticket}/attachments', [TicketController::class, 'attach'])
        ->middleware(['permission:tickets.add.attachments', 'throttle:api-uploads', 'secure.upload']);
    Route::get('tickets/{ticket}/attachments/{attachment}/download', [\App\Http\Controllers\Ticket\AttachmentController::class, 'download'])
        ->middleware('permission:tickets.details')
        ->whereNumber('attachment');
    Route::get('tickets/{ticket}/evaluation-template', [EvaluationController::class, 'templateForTicket'])
        ->middleware('permission:tickets.evaluate');
    Route::post('tickets/{ticket}/evaluate', [EvaluationController::class, 'submitForTicket'])
        ->middleware('permission:tickets.evaluate');
    Route::get('tickets/can-create', [TicketController::class, 'canCreate'])
        ->middleware('permission:tickets.create');
    Route::get('tickets/new-count', [TicketController::class, 'newCount'])
        ->middleware('permission:tickets.view');
    Route::patch('tickets/mark-viewed', [TicketController::class, 'markViewed'])
        ->middleware('permission:tickets.view');
    Route::post('tickets', [TicketController::class, 'store'])
        ->middleware(['permission:tickets.create', 'throttle:ticket-create', 'secure.upload']);
    Route::apiResource('tickets', TicketController::class)->only(['index', 'show'])
        ->middleware('permission:tickets.view')
        ->middlewareFor('show', 'permission:tickets.details');
    // Offices: authorization handled by OfficeController via authorizeResource + OfficePolicy.
    Route::apiResource('offices', OfficeController::class)->only(['index', 'show']);
    Route::post('offices', [OfficeController::class, 'store']);
    Route::match(['put', 'patch'], 'offices/{office}', [OfficeController::class, 'update']);
    Route::delete('offices/{office}', [OfficeController::class, 'destroy']);
    Route::get('offices/{office}/staff', [OfficeStaffController::class, 'index'])
        ->middleware('permission:office.staff.view');
    Route::get('offices/{office}/staff/search', [OfficeStaffController::class, 'search'])
        ->middleware('permission:office.staff.view');
    Route::post('offices/{office}/staff', [OfficeStaffController::class, 'store'])
        ->middleware('permission:office.staff.add');
    Route::delete('offices/{office}/staff/{user}', [OfficeStaffController::class, 'destroy'])
        ->middleware('permission:office.staff.remove');
    Route::get('offices/{office}/schedules', [OfficeScheduleController::class, 'index'])
        ->middleware('permission:offices.schedule.view');
    Route::put('offices/{office}/schedules', [OfficeScheduleController::class, 'update'])
        ->middleware('permission:offices.schedule.edit');


    // Office-admin assignment queue (permission-gated per route)
    Route::prefix('office')->group(function () {
        Route::get('tickets', [AssignmentController::class, 'officeIndex'])
            ->middleware('permission:tickets.view');
        Route::post('tickets/{ticket}/assign', [AssignmentController::class, 'assign'])
            ->middleware(['permission:tickets.assign', 'office.access']);
        Route::patch('tickets/{ticket}/reassign', [AssignmentController::class, 'reassign'])
            ->middleware(['permission:tickets.assign', 'office.access']);
        Route::post('tickets/{ticket}/transfer', [TransferController::class, 'transfer'])
            ->middleware(['permission:tickets.transfer', 'office.access']);
    });

    Route::get('staff/tickets', [AssignmentController::class, 'staffIndex'])
        ->middleware('permission:tickets.view');

    // Dashboard (focused, policy-protected endpoints — one question per
    // endpoint, scoped to the caller's business context via
    // TicketVisibilityService)
    Route::prefix('dashboard')->group(function () {
        Route::get('ticket-summary', [\App\Http\Controllers\Dashboard\DashboardController::class, 'ticketSummary'])
            ->middleware('permission:tickets.view');
    });

    // User management (permission-gated per route)
    Route::get('users', [UserController::class, 'index'])
        ->middleware('permission:users.view');
    Route::get('users/{user}', [UserController::class, 'show'])
        ->middleware('permission:users.view');
    Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])
        ->middleware('permission:users.edit');

    // University services
    Route::get('services/available', [ServiceController::class, 'available'])
        ->middleware('permission:services.available');
    Route::apiResource('services', ServiceController::class)->only(['index', 'show'])
        ->middleware('permission:office.services.view');
    Route::post('services', [ServiceController::class, 'store'])
        ->middleware('permission:office.services.create');
    Route::match(['put', 'patch'], 'services/{service}', [ServiceController::class, 'update'])
        ->middleware('permission:office.services.edit');
    Route::delete('services/{service}', [ServiceController::class, 'destroy'])
        ->middleware('permission:office.services.delete');

    // ARTA Compliance (permission-gated per route)
    Route::prefix('arta')->group(function () {
        Route::get('/', [ARTAController::class, 'index'])->middleware('permission:arta.view');
        Route::get('trend', [ARTAController::class, 'trend'])->middleware('permission:arta.view');
        Route::get('{id}', [ARTAController::class, 'show'])->middleware('permission:arta.view');
    });

    // Evaluations / Satisfaction Ratings
    Route::prefix('evaluations')->group(function () {
        Route::get('my', [EvaluationController::class, 'myEvaluations'])->middleware('permission:evaluations.submit');
        Route::get('/', [EvaluationController::class, 'index'])->middleware('permission:evaluations.results.view');
        Route::post('/', [EvaluationController::class, 'store'])->middleware('permission:evaluations.submit');
        Route::get('{id}', [EvaluationController::class, 'show'])->middleware('permission:evaluations.results.view');
    });

    Route::get('evaluation-templates', [EvaluationTemplateController::class, 'index'])
        ->middleware('permission:evaluations.view');
    Route::post('evaluation-templates', [EvaluationTemplateController::class, 'store'])
        ->middleware('permission:evaluations.template.create');
    Route::get('evaluation-templates/{evaluation_template}', [EvaluationTemplateController::class, 'show'])
        ->middleware('permission:evaluations.view');
    Route::match(['put', 'patch'], 'evaluation-templates/{evaluation_template}', [EvaluationTemplateController::class, 'update'])
        ->middleware('permission:evaluations.template.edit');
    Route::delete('evaluation-templates/{evaluation_template}', [EvaluationTemplateController::class, 'destroy'])
        ->middleware('permission:evaluations.template.delete');
    Route::patch('evaluation-templates/{evaluation_template}/archive', [EvaluationTemplateController::class, 'archive'])
        ->middleware('permission:evaluations.template.edit');
    Route::patch('evaluation-templates/{evaluation_template}/services', [EvaluationTemplateController::class, 'assignServices'])
        ->middleware('permission:evaluations.template.assign');

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->middleware('permission:notifications.view');
        Route::patch('{id}/read', [NotificationController::class, 'markAsRead'])->middleware('permission:notifications.view');
        Route::patch('read-all', [NotificationController::class, 'markAllAsRead'])->middleware('permission:notifications.view');
    });

    // Reports (permission-gated per route)
    Route::prefix('reports')->group(function () {
        Route::get('tickets', [ReportController::class, 'ticketSummary'])->middleware('permission:reports.view');
        Route::get('arta', [ReportController::class, 'artaCompliance'])->middleware('permission:reports.view');
        Route::get('offices', [ReportController::class, 'officePerformance'])->middleware('permission:reports.view');
        Route::get('evaluations', [ReportController::class, 'evaluationSummary'])->middleware('permission:reports.view');
        Route::get('admin-summary', [ReportController::class, 'adminSummary'])->middleware('permission:reports.view');

        // Performance Reports
        Route::prefix('performance')->group(function () {
            Route::get('staff-ranking', [PerformanceReportController::class, 'staffRanking'])->middleware('permission:reports.view');
            Route::get('staff', [PerformanceReportController::class, 'staffOwn'])->middleware('permission:reports.view');
            Route::get('staff/{staffId}', [PerformanceReportController::class, 'staffDetail'])->middleware('permission:reports.view');
            Route::get('office', [PerformanceReportController::class, 'officeOwn'])->middleware('permission:reports.view');
            Route::get('office/{officeId}', [PerformanceReportController::class, 'officeDetail'])->middleware('permission:reports.view');
            Route::get('university', [PerformanceReportController::class, 'university'])->middleware('permission:reports.view');
            Route::get('audit-logs', [PerformanceReportController::class, 'auditLogs'])->middleware('permission:audit.view');
            Route::get('ticket-analytics', [PerformanceReportController::class, 'ticketAnalytics'])->middleware('permission:reports.view');
            Route::get('export/{type}', [PerformanceReportController::class, 'export'])->middleware('permission:reports.export');
        });
    });

    // FAQ Management (permission-gated per route)
    Route::apiResource('faqs', \App\Http\Controllers\Faq\FaqController::class)->only(['index', 'show'])
        ->middleware('permission:faq.view|faq.view.all');
    Route::post('faqs', [\App\Http\Controllers\Faq\FaqController::class, 'store'])
        ->middleware('permission:faq.create');
    Route::match(['put', 'patch'], 'faqs/{faq}', [\App\Http\Controllers\Faq\FaqController::class, 'update'])
        ->middleware('permission:faq.create');
    Route::delete('faqs/{faq}', [\App\Http\Controllers\Faq\FaqController::class, 'destroy'])
        ->middleware('permission:faq.delete');

    // Audit Logs (permission-gated)
    Route::prefix('audit')->middleware('permission:audit.view')->group(function () {
        Route::get('/', [AuditController::class, 'index']);
        Route::get('{id}', [AuditController::class, 'show']);
    });

    // System Admin namespace (permission-gated per route)
    Route::prefix('admin')->group(function () {

        // System-admin user management (V6 §4.2, §18).
        // Distinct from /api/users which handles general CRUD;
        // this namespace is focused on status governance and audit.
        Route::get('users', [AdminUserController::class, 'index'])->middleware('permission:users.view');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->middleware('permission:users.view');
        Route::post('users', [AdminUserController::class, 'store'])->middleware('permission:users.edit');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->middleware('permission:users.delete');
        Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->middleware('permission:users.edit');
        Route::put('users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->middleware('permission:roles.assign_role');

        // Per-user direct permission overrides
        Route::post('users/{user}/permissions', [AdminUserController::class, 'grantPermission'])
            ->middleware('permission:permissions.edit');
        Route::delete('users/{user}/permissions/{slug}', [AdminUserController::class, 'revokePermission'])
            ->middleware('permission:permissions.edit');

        // Bulk role assignment
        Route::post('users/bulk-role', [AdminUserController::class, 'bulkUpdateRole'])
            ->middleware('permission:roles.assign_role');

        // Impersonation (V6 §18.7) — start impersonating another user
        Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])
            ->middleware('permission:users.impersonate');

        // Spatie Role Management
        //   catalog GETs → permissions.view; mutations → roles.* granular
        Route::get('roles/permissions', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'permissions'])
            ->middleware('permission:permissions.view');
        Route::get('roles/dependencies', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'dependencies'])
            ->middleware('permission:permissions.view');
        Route::get('roles', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'index'])
            ->middleware('permission:permissions.view');
        Route::get('roles/{role}', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'show'])
            ->middleware('permission:permissions.view');
        Route::post('roles', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'store'])
            ->middleware('permission:roles.create');
        Route::match(['put', 'patch'], 'roles/{role}', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'update'])
            ->middleware('permission:roles.edit');
        Route::delete('roles/{role}', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'destroy'])
            ->middleware('permission:roles.delete');
        Route::post('roles/{role}/clone', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'clone'])
            ->middleware('permission:roles.clone');
        Route::post('roles/{role}/restore-defaults', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'restoreDefaults'])
            ->middleware('permission:roles.restore');

        // Legal document management
        Route::get('legal', [AdminLegalController::class, 'index'])
            ->middleware('permission:legal.view');
        Route::get('legal/{legal_document}', [AdminLegalController::class, 'show'])
            ->middleware('permission:legal.view');
        Route::post('legal', [AdminLegalController::class, 'store'])
            ->middleware('permission:legal.create');
        Route::match(['put', 'patch'], 'legal/{legal_document}', [AdminLegalController::class, 'update'])
            ->middleware('permission:legal.edit');
        Route::post('legal/{legal_document}/publish', [AdminLegalController::class, 'publish'])
            ->middleware('permission:legal.publish');
        Route::post('legal/{legal_document}/archive', [AdminLegalController::class, 'archive'])
            ->middleware('permission:legal.publish');
        Route::get('legal/{type}/history', [AdminLegalController::class, 'history'])
            ->middleware('permission:legal.history')
            ->whereIn('type', ['terms', 'privacy', 'cookie']);
        Route::get('legal/{legal_document}/preview', [AdminLegalController::class, 'preview'])
            ->middleware('permission:legal.view')
            ->whereNumber('legal_document');

        // System settings
        Route::get('settings', [SystemSettingController::class, 'index'])
            ->middleware('permission:settings.manage');
        Route::put('settings', [SystemSettingController::class, 'update'])
            ->middleware('permission:settings.manage');

        // Site settings (branding)
        Route::get('site', [\App\Http\Controllers\Settings\SiteSettingController::class, 'show'])
            ->middleware('permission:settings.manage');
        Route::post('site', [\App\Http\Controllers\Settings\SiteSettingController::class, 'update'])
            ->middleware('permission:settings.manage');

        // Detailed health check (system admin only — exposes infrastructure details)
        Route::get('health/detailed', [HealthController::class, 'detailed'])
            ->middleware('permission:health.view');

        // System logs viewer (read-only backend log)
        Route::get('system-logs', [\App\Http\Controllers\SystemAdmin\SystemLogController::class, 'index'])
            ->middleware('permission:system.logs.view');

        // Feature Management (system admin — granular access)
        Route::get('features', [\App\Http\Controllers\SystemAdmin\FeatureController::class, 'index'])
            ->middleware('permission:features.view');
        Route::put('features/{feature}/status', [\App\Http\Controllers\SystemAdmin\FeatureController::class, 'updateStatus'])
            ->middleware('permission:features.status');
        Route::get('features/{feature}/history', [\App\Http\Controllers\SystemAdmin\FeatureController::class, 'history'])
            ->middleware('permission:features.history');
    });
});
