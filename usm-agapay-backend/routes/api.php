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
    // Local QA only — creates demo users and issues a Sanctum token.
    Route::post('demo', [AuthController::class, 'demo']);
});

// ── Health (public) ──────────────────────────────────────────────────────
// Detailed liveness check used by the admin health dashboard. Public
// on purpose — monitoring agents and load balancers probe without auth.
// The response is always 200; per-dependency status is in `checks`.
Route::get('health/detailed', [HealthController::class, 'detailed']);

Route::get('/debug-services', function () {
    return [
        'services' => \App\Domain\Service\Models\Service::all(),
        'offices' => \App\Domain\Office\Models\Office::all()
    ];
});

Route::get('/debug-services2', function (\Illuminate\Http\Request $request) {
    $user = \App\Domain\Auth\Models\User::where('email', 'qa.system.admin@usm.test')->first();
    if ($user) {
        \Illuminate\Support\Facades\Auth::login($user);
    }
    $service = new \App\Domain\Service\Services\ServiceCatalogService();
    return $service->list(['manage' => true, 'per_page' => 500]);
});

// ── Protected routes (requires valid Sanctum token) ──────────────────────
Route::middleware(['auth:sanctum', CheckAccountStatus::class, 'throttle:api-general'])->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me', [AuthController::class, 'updateProfile']);
        Route::post('me/avatar', [AuthController::class, 'updateAvatar']);
    });

    // Tickets
    Route::post('tickets/{ticket}/open', [TicketController::class, 'open'])
        ->middleware('role:office_admin,system_admin');
    Route::post('tickets/{ticket}/accept', [TicketController::class, 'accept']);
    Route::post('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])
        ->middleware('role:service_staff,office_admin,system_admin');
    Route::get('tickets/{ticket}/transfers', [TransferController::class, 'history'])
        ->middleware('role:client,service_staff,office_admin,system_admin');
    Route::patch('tickets/{ticket}/status', [TicketController::class, 'updateStatus'])
        ->middleware('role:office_admin,system_admin');
    Route::post('tickets/{ticket}/cancel', [TicketController::class, 'cancel']);
    Route::get('tickets/{ticket}/comments', [CommentController::class, 'index']);
    Route::post('tickets/{ticket}/comments', [TicketController::class, 'comment'])
        ->middleware('throttle:api-comments');
    Route::post('tickets/{ticket}/attachments', [TicketController::class, 'attach'])
        ->middleware('throttle:api-uploads', 'secure.upload');
    Route::get('tickets/{ticket}/attachments/{attachment}/download', [\App\Http\Controllers\Ticket\AttachmentController::class, 'download'])
        ->whereNumber('attachment');
    Route::get('tickets/{ticket}/evaluation-template', [EvaluationController::class, 'templateForTicket']);
    Route::post('tickets/{ticket}/evaluate', [EvaluationController::class, 'submitForTicket']);
    Route::get('tickets/can-create', [TicketController::class, 'canCreate']);
    Route::post('tickets', [TicketController::class, 'store']);
    Route::apiResource('tickets', TicketController::class)->only(['index', 'show']);

    // Offices: authenticated users may read; system admins create/delete;
    // office admins may update their assigned office only.
    Route::apiResource('offices', OfficeController::class)->only(['index', 'show']);
    Route::post('offices', [OfficeController::class, 'store'])->middleware('role:system_admin');
    Route::match(['put', 'patch'], 'offices/{office}', [OfficeController::class, 'update'])
        ->middleware('role:office_admin,system_admin');
    Route::delete('offices/{office}', [OfficeController::class, 'destroy'])->middleware('role:system_admin');
    Route::get('offices/{office}/staff', [OfficeStaffController::class, 'index'])
        ->middleware('role:office_admin,system_admin');
    Route::get('offices/{office}/staff/search', [OfficeStaffController::class, 'search'])
        ->middleware('role:office_admin,system_admin');
    Route::post('offices/{office}/staff', [OfficeStaffController::class, 'store'])
        ->middleware('role:office_admin,system_admin');
    Route::delete('offices/{office}/staff/{user}', [OfficeStaffController::class, 'destroy'])
        ->middleware('role:office_admin,system_admin');
    Route::get('offices/{office}/schedules', [OfficeScheduleController::class, 'index'])
        ->middleware('role:office_admin,system_admin');
    Route::put('offices/{office}/schedules', [OfficeScheduleController::class, 'update'])
        ->middleware('role:office_admin,system_admin');


    // Office-admin assignment queue
    Route::prefix('office')->middleware('role:office_admin,system_admin')->group(function () {
        Route::get('tickets', [AssignmentController::class, 'officeIndex']);
        Route::post('tickets/{ticket}/assign', [AssignmentController::class, 'assign'])->middleware('office.access');
        Route::patch('tickets/{ticket}/reassign', [AssignmentController::class, 'reassign'])->middleware('office.access');
        Route::post('tickets/{ticket}/transfer', [TransferController::class, 'transfer'])->middleware('office.access');
    });

    Route::get('staff/tickets', [AssignmentController::class, 'staffIndex'])
        ->middleware('role:service_staff');

    // User management: system admins can manage all users and office assignments.
    Route::apiResource('users', UserController::class)
        ->only(['index', 'show', 'update'])
        ->middleware('role:system_admin');

    // University services: authenticated users may read; office admins mutate
    // only services inside their assigned office; system admins may mutate all.
    Route::apiResource('services', ServiceController::class)->only(['index', 'show']);
    Route::apiResource('services', ServiceController::class)
        ->except(['index', 'show'])
        ->middleware('role:office_admin,system_admin');

    // ARTA Compliance
    Route::prefix('arta')->middleware('role:service_staff,office_admin,system_admin')->group(function () {
        Route::get('/', [ARTAController::class, 'index']);
        Route::get('trend', [ARTAController::class, 'trend']);
        Route::post('/', [ARTAController::class, 'store']);
        Route::get('{id}', [ARTAController::class, 'show']);
        Route::put('{id}', [ARTAController::class, 'update']);
    });

    // Evaluations / Satisfaction Ratings
    Route::prefix('evaluations')->group(function () {
        Route::get('/', [EvaluationController::class, 'index']);
        Route::post('/', [EvaluationController::class, 'store']);
        Route::get('{id}', [EvaluationController::class, 'show']);
    });

    Route::apiResource('evaluation-templates', EvaluationTemplateController::class)
        ->middleware('role:system_admin');
    Route::patch('evaluation-templates/{evaluation_template}/archive', [EvaluationTemplateController::class, 'archive'])
        ->middleware('role:system_admin');

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::patch('{id}/read', [NotificationController::class, 'markAsRead']);
        Route::patch('read-all', [NotificationController::class, 'markAllAsRead']);
    });

    // Reports (admin/staff only)
    Route::prefix('reports')->middleware('role:service_staff,office_admin,system_admin')->group(function () {
        Route::get('tickets', [ReportController::class, 'ticketSummary']);
        Route::get('arta', [ReportController::class, 'artaCompliance']);
        Route::get('offices', [ReportController::class, 'officePerformance']);
        Route::get('evaluations', [ReportController::class, 'evaluationSummary']);

        // Performance Reports
        Route::prefix('performance')->group(function () {
            Route::get('staff-ranking', [PerformanceReportController::class, 'staffRanking']);
            Route::get('staff', [PerformanceReportController::class, 'staffOwn']);
            Route::get('staff/{staffId}', [PerformanceReportController::class, 'staffDetail']);
            Route::get('offices/ranking', [PerformanceReportController::class, 'officeRanking']);
            Route::get('office', [PerformanceReportController::class, 'officeOwn']);
            Route::get('office/{officeId}', [PerformanceReportController::class, 'officeDetail']);
            Route::get('university', [PerformanceReportController::class, 'university']);
            Route::get('audit-logs', [PerformanceReportController::class, 'auditLogs']);
            Route::get('ticket-analytics', [PerformanceReportController::class, 'ticketAnalytics']);
            Route::get('export/{type}', [PerformanceReportController::class, 'export']);
        });
    });

    // Audit Logs (admin only)
    Route::prefix('audit')->middleware('role:system_admin')->group(function () {
        Route::get('/', [AuditController::class, 'index']);
        Route::get('{id}', [AuditController::class, 'show']);
    });

    // System Admin namespace
    Route::prefix('admin')->middleware('role:system_admin')->group(function () {

        // System-admin user management (V6 §4.2, §18).
        // Distinct from /api/users which handles general CRUD;
        // this namespace is focused on status governance and audit.
        Route::get('users', [AdminUserController::class, 'index']);
        Route::get('users/{user}', [AdminUserController::class, 'show']);
        Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus']);
        Route::put('users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->middleware('spotie:roles.manage');

        // Spotie Role Management
        Route::get('roles/permissions', [\App\Http\Controllers\SystemAdmin\RoleController::class, 'permissions'])
            ->middleware('spotie:roles.manage');
        Route::apiResource('roles', \App\Http\Controllers\SystemAdmin\RoleController::class)
            ->only(['index', 'show', 'update'])
            ->middleware('spotie:roles.manage');
    });
});
