<?php

namespace App\Http\Controllers\Dashboard;

use App\Domain\Report\Services\TicketVisibilityService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Focused, policy-protected dashboard endpoints.
 *
 * Each method answers exactly one question about the caller's ticket
 * domain and scopes its query to the caller's business context via
 * TicketVisibilityService — there is intentionally no "everything at
 * once" dashboard endpoint. Widgets on the frontend call the specific
 * endpoint they need and load independently.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly TicketVisibilityService $visibility)
    {
    }

    /**
     * GET /api/dashboard/ticket-summary
     *
     * Status breakdown of the tickets visible to the caller. The shape
     * mirrors GET /api/reports/tickets so the frontend KPI widgets can
     * share one parser.
     */
    public function ticketSummary(Request $request): JsonResponse
    {
        $query = $this->visibility->query($request->user());

        $byStatus = (clone $query)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => [
                'total' => (int) $byStatus->sum(),
                'open' => (int) $byStatus->only(['open', 'in_progress'])->sum(),
                'resolved' => (int) $byStatus->get('resolved', 0),
                'closed' => (int) $byStatus->get('closed', 0),
                'cancelled' => (int) $byStatus->only(['cancelled_by_client', 'cancelled_by_office'])->sum(),
                'by_status' => $byStatus,
            ],
        ]);
    }
}
