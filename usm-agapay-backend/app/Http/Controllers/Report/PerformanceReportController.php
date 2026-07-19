<?php

namespace App\Http\Controllers\Report;

use App\Domain\Auth\Models\User;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Office\Models\Office;
use App\Domain\Report\Services\ExportService;
use App\Domain\Report\Services\OfficePerformanceService;
use App\Domain\Report\Services\StaffPerformanceService;
use App\Domain\Report\Services\UniversityPerformanceService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class PerformanceReportController extends Controller
{
    public function __construct(
        protected StaffPerformanceService $staffService,
        protected OfficePerformanceService $officeService,
        protected UniversityPerformanceService $universityService,
        protected ExportService $exportService,
    ) {}

    /**
     * GET /api/reports/performance/staff
     * Current staff member's own performance.
     */
    public function staffOwn(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeStaff($user);

        $metrics = $this->staffService->metricsForStaff($user->id, $request->only([
            'date_from', 'date_to', 'status', 'category', 'priority',
        ]));

        return response()->json(['data' => $metrics]);
    }

    /**
     * GET /api/reports/performance/staff/{staffId}
     * View a specific staff member's performance (office_admin+).
     */
    public function staffDetail(Request $request, int $staffId): JsonResponse
    {
        $user = $request->user();
        $this->authorizeViewStaff($user, $staffId);

        $metrics = $this->staffService->metricsForStaff($staffId, $request->only([
            'date_from', 'date_to', 'status', 'category', 'priority',
        ]));

        return response()->json(['data' => $metrics]);
    }

    /**
     * GET /api/reports/performance/staff-ranking
     * Staff ranking within an office (or all for sysadmin).
     */
    public function staffRanking(Request $request): JsonResponse
    {
        $user = $request->user();

        $officeId = $request->input('office_id');
        if (!$officeId && !$user->hasRole('system_admin')) {
            $officeId = $user->offices()->first()?->id;
        }

        if ($officeId && !$user->hasRole('system_admin')) {
            $userOfficeIds = $user->offices()->pluck('id')->toArray();
            if (!in_array((int) $officeId, $userOfficeIds)) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }
        }

        $staff = User::permission('tickets.view')
            ->when($officeId, fn($q, $id) => $q->whereHas('offices', fn($oq) => $oq->where('offices.id', $id)))
            ->with('offices')
            ->get();

        $rankings = $staff->map(function ($s) use ($request) {
            return $this->staffService->metricsForStaff($s->id, $request->only([
                'date_from', 'date_to', 'status', 'category', 'priority',
            ]));
        })->toArray();

        $sortedByProductivity = collect($rankings)->sortByDesc('completion_rate')->values()->toArray();
        $sortedBySpeed = collect($rankings)->sortBy('average_resolution_time_hours')->values()->toArray();
        $sortedByCompleted = collect($rankings)->sortByDesc('total_resolved')->values()->toArray();
        $sortedBySatisfaction = collect($rankings)->sortByDesc('satisfaction_rating')->values()->toArray();
        $sortedByResponse = collect($rankings)->sortBy('average_response_time_hours')->values()->toArray();

        return response()->json(['data' => [
            'by_productivity' => $sortedByProductivity,
            'by_resolution_speed' => $sortedBySpeed,
            'by_tickets_completed' => $sortedByCompleted,
            'by_satisfaction' => $sortedBySatisfaction,
            'by_response_time' => $sortedByResponse,
        ]]);
    }

    /**
     * GET /api/reports/performance/office
     * Office admin's own office performance.
     */
    public function officeOwn(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeOfficeAccess($user);

        $officeId = $request->input('office_id');
        if (!$officeId) {
            if ($user->hasRole('system_admin')) {
                $officeId = Office::first()?->id;
            } else {
                $officeId = $user->offices()->first()?->id;
            }
        }

        if (!$officeId) {
            return response()->json(['message' => 'No office found.'], 404);
        }

        $metrics = $this->officeService->metricsForOffice((int) $officeId, $request->only([
            'date_from', 'date_to', 'status', 'category', 'priority',
        ]));

        return response()->json(['data' => $metrics]);
    }

    /**
     * GET /api/reports/performance/office/{officeId}
     * System admin or office admin viewing a specific office.
     */
    public function officeDetail(Request $request, int $officeId): JsonResponse
    {
        $user = $request->user();
        if (!$user->hasRole('system_admin')) {
            $userOfficeIds = $user->offices()->pluck('id')->toArray();
            if (!in_array($officeId, $userOfficeIds)) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }
        }

        $metrics = $this->officeService->metricsForOffice($officeId, $request->only([
            'date_from', 'date_to', 'status', 'category', 'priority',
        ]));

        return response()->json(['data' => $metrics]);
    }

    /**
     * GET /api/reports/performance/offices/ranking
     * Office and system admin — all offices ranked (sysadmin) or own office (office_admin).
     */
    public function officeRanking(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole('system_admin')) {
            $officeId = $request->user()->offices()->first()?->id;
            if (!$officeId) {
                return response()->json(['message' => 'No office found.'], 404);
            }
            $metrics = $this->officeService->metricsForOffice((int) $officeId, $request->only([
                'date_from', 'date_to', 'status', 'category', 'priority',
            ]));
            $comparison = [
                'office_id' => $officeId,
                'office_name' => $request->user()->offices()->first()?->name ?? 'Office',
                'total_tickets' => $metrics['total_tickets'],
                'completion_rate' => round(($metrics['resolved_tickets'] / max($metrics['total_tickets'], 1)) * 100, 2),
                'average_resolution_time_hours' => $metrics['average_resolution_time_hours'],
                'average_response_time_hours' => $metrics['average_response_time_hours'],
                'pending_tickets' => $metrics['submitted_tickets'],
                'satisfaction_rating' => $metrics['satisfaction_rating'],
                'productivity_score' => round(($metrics['resolved_tickets'] / max($metrics['total_tickets'], 1)) * 100, 2),
            ];
            return response()->json(['data' => [
                'office_rankings' => ['by_productivity' => [$comparison]],
                'office_comparisons' => [$comparison],
            ]]);
        }

        $universityMetrics = $this->universityService->universityMetrics($request->only([
            'date_from', 'date_to', 'office_id', 'status', 'category', 'priority',
        ]));

        return response()->json(['data' => [
            'office_rankings' => $universityMetrics['office_rankings'],
            'office_comparisons' => $universityMetrics['office_comparisons'],
        ]]);
    }

    /**
     * GET /api/reports/performance/university
     * System admin only — university-wide analytics.
     */
    public function university(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole('system_admin')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $metrics = $this->universityService->universityMetrics($request->only([
            'date_from', 'date_to', 'office_id', 'status', 'category', 'priority',
        ]));

        return response()->json(['data' => $metrics]);
    }

    /**
     * GET /api/reports/performance/audit-logs
     * System admin only — audit and monitoring data.
     */
    public function auditLogs(Request $request): JsonResponse
    {
        if (!$request->user()->hasPermissionTo('audit.view') || !$request->user()->hasPermissionTo('reports.view')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $logs = AuditLog::with('actor')
            ->when($request->filled('action'), fn($q, $v) => $q->where('action', $v))
            ->when($request->filled('entity_type'), fn($q, $v) => $q->where('entity_type', $v))
            ->when($request->filled('date_from'), fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($request->filled('date_to'), fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 50));

        return response()->json($logs);
    }

    /**
     * GET /api/reports/performance/ticket-analytics
     * System admin only — advanced analytics.
     */
    public function ticketAnalytics(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole('system_admin')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $metrics = $this->universityService->universityMetrics($request->only([
            'date_from', 'date_to', 'office_id', 'status', 'category', 'priority',
        ]));

        return response()->json(['data' => [
            'monthly_trends' => $metrics['monthly_trends'],
            'ticket_categories' => $metrics['ticket_categories'],
            'ticket_volume_by_office' => $metrics['ticket_volume_by_office'],
            'status_distribution' => $metrics['status_distribution'],
            'priority_distribution' => $metrics['priority_distribution'],
            'user_activity' => $metrics['user_activity'],
            'system_usage' => $metrics['system_usage'],
            'peak_hours' => $metrics['peak_hours'],
            'ticket_forecasting' => $metrics['ticket_forecasting'],
            'historical_trends' => $metrics['historical_trends'],
        ]]);
    }

    /**
     * GET /api/reports/performance/export/{type}
     * Export performance data as CSV or JSON.
     */
    public function export(Request $request, string $type)
    {
        $user = $request->user();
        $scope = $request->input('scope', 'own');

        if ($scope === 'university' && !$user->hasRole('system_admin')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($scope === 'staff') {
            $staffId = (int) $request->input('staff_id', $user->id);
            if ($staffId !== $user->id && !$user->hasRole('system_admin')) {
                if (!$user->hasPermissionTo('offices.view')) {
                    return response()->json(['message' => 'Forbidden.'], 403);
                }
                $staffBelongsToOffice = $user->offices()->whereHas('staff', fn($q) => $q->where('user_id', $staffId))->exists();
                if (!$staffBelongsToOffice) {
                    return response()->json(['message' => 'Forbidden.'], 403);
                }
            }
        }

        if ($scope === 'office') {
            $officeId = $request->input('office_id');
            if ($officeId && !$user->hasRole('system_admin')) {
                $userOfficeIds = $user->offices()->pluck('id')->toArray();
                if (!in_array((int) $officeId, $userOfficeIds)) {
                    return response()->json(['message' => 'Forbidden.'], 403);
                }
            }
        }

        $data = match ($scope) {
            'staff' => $this->staffService->metricsForStaff(
                $request->input('staff_id', $user->id),
                $request->only(['date_from', 'date_to', 'status', 'category', 'priority'])
            ),
            'office' => $this->officeService->metricsForOffice(
                $request->input('office_id', $user->offices()->first()?->id),
                $request->only(['date_from', 'date_to', 'status', 'category', 'priority'])
            ),
            'university' => $this->universityService->universityMetrics($request->only(['date_from', 'date_to', 'office_id', 'status', 'category', 'priority'])),
            default => [],
        };

        $filename = 'performance-report-' . now()->format('Y-m-d');

        return match ($type) {
            'csv' => $this->exportService->exportCsv(
                $filename,
                ['metric', 'value'],
                $this->flattenForCsv($data)
            ),
            default => $this->exportService->exportJson($data, $filename),
        };
    }

    private function flattenForCsv(array $data, string $prefix = ''): array
    {
        $rows = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if (isset($value[0]) && is_array($value[0])) {
                    continue;
                }
                $rows = array_merge($rows, $this->flattenForCsv($value, $prefix . $key . '.'));
            } else {
                $rows[] = ['metric' => $prefix . $key, 'value' => (string) $value];
            }
        }
        return $rows;
    }

    private function authorizeStaff($user): void
    {
        if (!$user->hasPermissionTo('tickets.view')) {
            abort(403, 'Forbidden.');
        }
    }

    private function authorizeViewStaff($user, int $staffId): void
    {
        if ($user->hasRole('system_admin')) {
            return;
        }
        
        if ($user->hasPermissionTo('offices.view')) {
            $staffBelongsToOffice = $user->offices()->whereHas('staff', fn($q) => $q->where('user_id', $staffId))->exists();
            if (!$staffBelongsToOffice) {
                abort(403, 'Forbidden.');
            }
            return;
        }

        if ($user->id !== $staffId) {
            abort(403, 'Forbidden.');
        }
    }

    private function authorizeOfficeAccess($user): void
    {
        if (!$user->hasPermissionTo('offices.view') && !$user->hasPermissionTo('offices.edit')) {
            abort(403, 'Forbidden.');
        }
    }
}
