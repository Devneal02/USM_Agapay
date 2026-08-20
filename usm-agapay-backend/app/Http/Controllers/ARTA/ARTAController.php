<?php

namespace App\Http\Controllers\ARTA;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ARTA Compliance Controller
 *
 * Handles ARTA (Anti-Red Tape Authority) compliance tracking
 * for citizen charter service delivery timelines.
 */
class ARTAController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = (int) $request->integer('per_page', 15);
        $status = $request->query('arta_status');

        $metrics = ARTAMetric::query()
            ->with('ticket.service', 'ticket.currentOffice', 'ticket.client')
            ->when(! $user->hasRole('system_admin'), function ($query) use ($user) {
                $officeIds = $user->offices()->pluck('offices.id');
                $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
            })
            ->when($status === 'breach', function ($query) {
                $query->where('breached', true);
            })
            ->when($status === 'warning', function ($query) {
                $query->where('breached', false)
                    ->where(function ($q) {
                        $q->whereNotNull('warned_at')
                            ->orWhere('remaining_time', '<=', 24);
                    });
            })
            ->when($status === 'on_track' || $status === 'compliant', function ($query) {
                $query->where('breached', false)
                    ->whereNull('warned_at')
                    ->where(function ($q) {
                        $q->whereNull('remaining_time')
                            ->orWhere('remaining_time', '>', 24);
                    });
            })
            ->orderBy('start_date', 'desc')
            ->paginate($perPage);

        return response()->json($metrics);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        $query = ARTAMetric::query()
            ->with('ticket.service', 'ticket.currentOffice', 'ticket.client')
            ->whereKey($id)
            ->orWhere('ticket_id', $id);

        if (! $user->hasRole('system_admin')) {
            $officeIds = $user->offices()->pluck('offices.id');
            $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
        }

        $metric = $query->firstOrFail();

        return response()->json($metric);
    }

    public function trend(Request $request): JsonResponse
    {
        $user = $request->user();
        $months = (int) $request->integer('months', 12);

        $query = ARTAMetric::query()
            ->select(
                DB::raw("FORMAT(start_date, 'yyyy-MM') as month"),
                DB::raw('count(*) as total'),
                DB::raw('sum(case when breached = 1 then 1 else 0 end) as breached'),
                DB::raw('sum(case when warned_at is not null and breached = 0 then 1 else 0 end) as warning')
            )
            ->where('start_date', '>=', now()->subMonths($months)->startOfMonth())
            ->when(! $user->hasRole('system_admin'), function ($query) use ($user) {
                $officeIds = $user->offices()->pluck('offices.id');
                $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
            })
            ->groupBy(DB::raw("FORMAT(start_date, 'yyyy-MM')"))
            ->orderBy('month')
            ->get();

        return response()->json(['data' => $query]);
    }
}
