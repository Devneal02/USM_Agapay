<?php

use App\Http\Controllers\ARTA\ARTAController;
use App\Http\Controllers\Assignment\AssignmentController;
use App\Http\Controllers\Audit\AuditController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Evaluation\EvaluationController;
use App\Http\Controllers\Evaluation\EvaluationTemplateController;
use App\Http\Controllers\HealthController;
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
use App\Http\Controllers\Transfer\TransferController;
use App\Http\Controllers\User\UserController;
use App\Http\Middleware\CheckAccountStatus;
use Illuminate\Support\Facades\Route;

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

// ── Health (public) ──────────────────────────────────────────────────────
// Detailed liveness check used by the admin health dashboard. Public
// on purpose — monitoring agents and load balancers probe without auth.
// The response is always 200; per-dependency status is in `checks`.
Route::get('health/detailed', [HealthController::class, 'detailed']);

// ── Protected routes (requires valid Sanctum token) ──────────────────────
Route::middleware(['auth:sanctum', CheckAccountStatus::class, 'throttle:api-general'])->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me'])
            ->middleware('permission:profile.view');
        Route::put('me', [AuthController::class, 'updateProfile'])
            ->middleware('permission:profile.edit');
        Route::post('me/avatar', [AuthController::class, 'updateAvatar'])
            ->middleware('permission:profile.edit');
    });

    // Tickets
    Route::post('tickets/{ticket}/open', [TicketController::class, 'open'])
        ->middleware(['role:office_admin,system_admin', 'permission:tickets.open']);
    Route::post('tickets/{ticket}/accept', [TicketController::class, 'accept'])
        ->middleware('permission:tickets.open');
    Route::post('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])
        ->middleware(['role:service_staff,office_admin,system_admin', 'permission:tickets.resolve']);
    Route::get('tickets/{ticket}/transfers', [TransferController::class, 'history'])
        ->middleware(['role:client,service_staff,office_admin,system_admin', 'permission:tickets.view']);
    Route::patch('tickets/{ticket}/status', [TicketController::class, 'updateStatus'])
        ->middleware(['role:office_admin,system_admin', 'permission:tickets.open']);
    Route::post('tickets/{ticket}/cancel', [TicketController::class, 'cancel'])
        ->middleware('permission:tickets.cancel');
    Route::get('tickets/{ticket}/comments', [CommentController::class, 'index'])
        ->middleware('permission:tickets.comment');
    Route::post('tickets/{ticket}/comments', [TicketController::class, 'comment'])
        ->middleware(['permission:tickets.comment', 'throttle:api-comments']);
    Route::post('tickets/{ticket}/attachments', [TicketController::class, 'attach'])
        ->middleware(['permission:tickets.add.attachments', 'throttle:api-uploads', 'secure.upload']);
    Route::get('tickets/{ticket}/attachments/{attachment}/download', [\App\Http\Controllers\Ticket\AttachmentController::class, 'download'])
        ->middleware('permission:tickets.add.attachments')
        ->whereNumber('attachment');
    Route::get('tickets/{ticket}/evaluation-template', [EvaluationController::class, 'templateForTicket'])
        ->middleware('permission:tickets.evaluate');
    Route::post('tickets/{ticket}/evaluate', [EvaluationController::class, 'submitForTicket'])
        ->middleware('permission:tickets.evaluate');
    Route::get('tickets/can-create', [TicketController::class, 'canCreate'])
        ->middleware('permission:tickets.create');
    Route::post('tickets', [TicketController::class, 'store'])
        ->middleware('permission:tickets.create');
    Route::apiResource('tickets', TicketController::class)->only(['index', 'show'])
        ->middleware('permission:tickets.view');
    // FLAGGED: tickets.delete has no equivalent in the new permission catalog — needs a decision
    Route::delete('tickets/{ticket}', [TicketController::class, 'destroy'])
        ->middleware(['role:system_admin', 'permission:tickets.delete']);

    // Offices: authenticated users may read; system admins create/delete;
    // office admins may update their assigned office only.
    Route::apiResource('offices', OfficeController::class)->only(['index', 'show'])
        ->middleware('permission:offices.view');
    Route::post('offices', [OfficeController::class, 'store'])
        ->middleware(['role:system_admin', 'permission:offices.edit']);
    Route::match(['put', 'patch'], 'offices/{office}', [OfficeController::class, 'update'])
        ->middleware(['role:office_admin,system_admin', 'permission:offices.edit']);
    Route::delete('offices/{office}', [OfficeController::class, 'destroy'])
        ->middleware(['role:system_admin', 'permission:offices.delete']);
    Route::get('offices/{office}/staff', [OfficeStaffController::class, 'index'])
        ->middleware(['role:office_admin,system_admin', 'permission:staff.view']);
    Route::get('offices/{office}/staff/search', [OfficeStaffController::class, 'search'])
        ->middleware(['role:office_admin,system_admin', 'permission:staff.view']);
    Route::post('offices/{office}/staff', [OfficeStaffController::class, 'store'])
        ->middleware(['role:office_admin,system_admin', 'permission:staff.add']);
    Route::delete('offices/{office}/staff/{user}', [OfficeStaffController::class, 'destroy'])
        ->middleware(['role:office_admin,system_admin', 'permission:staff.remove']);
    Route::get('offices/{office}/schedules', [OfficeScheduleController::class, 'index'])
        ->middleware(['role:office_admin,system_admin', 'permission:offices.schedules.view']);
    Route::put('offices/{office}/schedules', [OfficeScheduleController::class, 'update'])
        ->middleware(['role:office_admin,system_admin', 'permission:offices.schedules.edit']);


    // Office-admin assignment queue
    Route::prefix('office')->middleware('role:office_admin,system_admin')->group(function () {
        Route::get('tickets', [AssignmentController::class, 'officeIndex'])
            ->middleware('permission:tickets.view');
        Route::post('tickets/{ticket}/assign', [AssignmentController::class, 'assign'])
            ->middleware(['permission:tickets.open', 'office.access']);
        Route::patch('tickets/{ticket}/reassign', [AssignmentController::class, 'reassign'])
            ->middleware(['permission:tickets.open', 'office.access']);
        Route::post('tickets/{ticket}/transfer', [TransferController::class, 'transfer'])
            ->middleware(['permission:tickets.transfer', 'office.access']);
    });

    Route::get('staff/tickets', [AssignmentController::class, 'staffIndex'])
        ->middleware(['role:service_staff', 'permission:tickets.view']);

    // User management: system admins can manage all users and office assignments.
    Route::get('users', [UserController::class, 'index'])
        ->middleware(['role:system_admin', 'permission:users.view']);
    Route::get('users/{user}', [UserController::class, 'show'])
        ->middleware(['role:system_admin', 'permission:users.view']);
    Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])
        ->middleware(['role:system_admin', 'permission:users.edit']);

    // University services: authenticated users may read; office admins mutate
    // only services inside their assigned office; system admins may mutate all.
    Route::apiResource('services', ServiceController::class)->only(['index', 'show'])
        ->middleware('permission:services.view');
    Route::apiResource('services', ServiceController::class)
        ->except(['index', 'show'])
        ->middleware(['role:office_admin,system_admin', 'permission:services.edit']);

    // ARTA Compliance
    Route::prefix('arta')->middleware('role:service_staff,office_admin,system_admin')->group(function () {
        Route::get('/', [ARTAController::class, 'index'])->middleware('permission:arta.view');
        Route::get('trend', [ARTAController::class, 'trend'])->middleware('permission:arta.view');
        // FLAGGED: arta.manage has no equivalent in the new permission catalog — needs a decision
        Route::post('/', [ARTAController::class, 'store'])->middleware('permission:arta.manage');
        Route::get('{id}', [ARTAController::class, 'show'])->middleware('permission:arta.view');
        // FLAGGED: arta.manage has no equivalent in the new permission catalog — needs a decision
        Route::put('{id}', [ARTAController::class, 'update'])->middleware('permission:arta.manage');
    });

    // Evaluations / Satisfaction Ratings
    Route::prefix('evaluations')->group(function () {
        Route::get('/', [EvaluationController::class, 'index'])->middleware('permission:evaluations.results.view');
        Route::post('/', [EvaluationController::class, 'store'])->middleware('permission:evaluations.submit');
        Route::get('{id}', [EvaluationController::class, 'show'])->middleware('permission:evaluations.results.view');
    });

    Route::get('evaluation-templates', [EvaluationTemplateController::class, 'index'])
        ->middleware(['role:system_admin', 'permission:evaluations.view']);
    Route::post('evaluation-templates', [EvaluationTemplateController::class, 'store'])
        ->middleware(['role:system_admin', 'permission:evaluations.template.create']);
    Route::get('evaluation-templates/{evaluation_template}', [EvaluationTemplateController::class, 'show'])
        ->middleware(['role:system_admin', 'permission:evaluations.view']);
    Route::match(['put', 'patch'], 'evaluation-templates/{evaluation_template}', [EvaluationTemplateController::class, 'update'])
        ->middleware(['role:system_admin', 'permission:evaluations.template.edit']);
    Route::delete('evaluation-templates/{evaluation_template}', [EvaluationTemplateController::class, 'destroy'])
        ->middleware(['role:system_admin', 'permission:evaluations.template.delete']);
    Route::patch('evaluation-templates/{evaluation_template}/archive', [EvaluationTemplateController::class, 'archive'])
        ->middleware(['role:system_admin', 'permission:evaluations.template.edit']);

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->middleware('permission:notifications.view');
        Route::patch('{id}/read', [NotificationController::class, 'markAsRead'])->middleware('permission:notifications.view');
        Route::patch('read-all', [NotificationController::class, 'markAllAsRead'])->middleware('permission:notifications.view');
    });

    // Reports (admin/staff only)
    Route::prefix('reports')->middleware('role:service_staff,office_admin,system_admin')->group(function () {
        Route::get('tickets', [ReportController::class, 'ticketSummary'])->middleware('permission:reports.view');
        Route::get('arta', [ReportController::class, 'artaCompliance'])->middleware('permission:reports.view');
        Route::get('offices', [ReportController::class, 'officePerformance'])->middleware('permission:reports.view');
        Route::get('evaluations', [ReportController::class, 'evaluationSummary'])->middleware('permission:reports.view');

        // Performance Reports
        Route::prefix('performance')->group(function () {
            Route::get('staff-ranking', [PerformanceReportController::class, 'staffRanking'])->middleware('permission:reports.performance.office');
            Route::get('staff', [PerformanceReportController::class, 'staffOwn'])->middleware('permission:reports.performance.staff');
            Route::get('staff/{staffId}', [PerformanceReportController::class, 'staffDetail'])->middleware('permission:reports.performance.office');
            // FLAGGED: reports.performance.university has no equivalent in the new permission catalog — needs a decision
            Route::get('offices/ranking', [PerformanceReportController::class, 'officeRanking'])->middleware('permission:reports.performance.university');
            Route::get('office', [PerformanceReportController::class, 'officeOwn'])->middleware('permission:reports.performance.office');
            Route::get('office/{officeId}', [PerformanceReportController::class, 'officeDetail'])->middleware('permission:reports.performance.office');
            // FLAGGED: reports.performance.university has no equivalent in the new permission catalog — needs a decision
            Route::get('university', [PerformanceReportController::class, 'university'])->middleware('permission:reports.performance.university');
            Route::get('audit-logs', [PerformanceReportController::class, 'auditLogs'])->middleware('permission:audit.view');
            Route::get('ticket-analytics', [PerformanceReportController::class, 'ticketAnalytics'])->middleware('permission:reports.view');
            Route::get('export/{type}', [PerformanceReportController::class, 'export'])->middleware('permission:reports.export');
        });
    });

    // FAQ Management (admin)
    Route::apiResource('faqs', \App\Http\Controllers\Faq\FaqController::class)->only(['index', 'show'])
        ->middleware('permission:faq.view');
    Route::post('faqs', [\App\Http\Controllers\Faq\FaqController::class, 'store'])
        ->middleware(['role:office_admin,system_admin', 'permission:faq.edit']);
    Route::match(['put', 'patch'], 'faqs/{faq}', [\App\Http\Controllers\Faq\FaqController::class, 'update'])
        ->middleware(['role:office_admin,system_admin', 'permission:faq.edit']);
    Route::delete('faqs/{faq}', [\App\Http\Controllers\Faq\FaqController::class, 'destroy'])
        ->middleware(['role:office_admin,system_admin', 'permission:faq.delete']);

    // Audit Logs (admin only)
    Route::prefix('audit')->middleware(['role:system_admin', 'permission:audit.view'])->group(function () {
        Route::get('/', [AuditController::class, 'index']);
        Route::get('{id}', [AuditController::class, 'show']);
    });

    // System Admin namespace
    Route::prefix('admin')->middleware('role:system_admin')->group(function () {

        // System-admin user management (V6 §4.2, §18).
        // Distinct from /api/users which handles general CRUD;
        // this namespace is focused on status governance and audit.
        Route::get('users', [AdminUserController::class, 'index'])->middleware('permission:users.view');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->middleware('permission:users.view');
        Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->middleware('permission:users.edit');
        Route::put('users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->middleware('permission:users.assign_roles');

        // Per-user direct permission overrides
        Route::post('users/{user}/permissions', [AdminUserController::class, 'grantPermission'])
            ->middleware('permission:permissions.edit');
        Route::delete('users/{user}/permissions/{slug}', [AdminUserController::class, 'revokePermission'])
            ->middleware('permission:permissions.edit');

        // Bulk role assignment
        Route::post('users/bulk-role', [AdminUserController::class, 'bulkUpdateRole'])
            ->middleware('permission:users.assign_roles');

        // Spatie Role Management
        Route::get('roles/permissions', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'permissions'])
            ->middleware('permission:permissions.edit');
        Route::get('roles/dependencies', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'dependencies'])
            ->middleware('permission:permissions.edit');
        Route::apiResource('roles', \App\Http\Controllers\SystemAdmin\RoleController::class)
            ->only(['index', 'show', 'update'])
            ->middleware('permission:permissions.edit');
    });
});
