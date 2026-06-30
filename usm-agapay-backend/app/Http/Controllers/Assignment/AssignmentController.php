<?php

namespace App\Http\Controllers\Assignment;

use App\Domain\Ticket\Services\AssignmentService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\AssignTicketRequest;
use App\Http\Requests\Assignment\OfficeTicketIndexRequest;
use App\Http\Requests\Assignment\ReassignTicketRequest;
use App\Http\Requests\Assignment\StaffTicketIndexRequest;
use App\Http\Resources\Ticket\TicketResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;

class AssignmentController extends Controller
{
    use QueryFilterTrait;

    public function __construct(private readonly AssignmentService $assignments) {}

    /**
     * POST /office/tickets/{ticket}/assign
     */
    public function assign(AssignTicketRequest $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->assignments->assign(
            $request->user(),
            $ticket,
            (int) $request->validated('staff_id'),
        )))->response();
    }

    /**
     * PATCH /office/tickets/{ticket}/reassign
     */
    public function reassign(ReassignTicketRequest $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->assignments->reassign(
            $request->user(),
            $ticket,
            (int) $request->validated('staff_id'),
        )))->response();
    }

    /**
     * GET /office/tickets
     */
    public function officeIndex(OfficeTicketIndexRequest $request): JsonResponse
    {
        $paginator = $this->assignments->listForOffice(
            $request->user(),
            $request->validated(),
            $request->statuses(),
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator, TicketResource::class);
    }

    /**
     * GET /staff/tickets
     */
    public function staffIndex(StaffTicketIndexRequest $request): JsonResponse
    {
        $paginator = $this->assignments->listForStaff(
            $request->user(),
            $request->validated(),
            $request->statuses(),
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator, TicketResource::class);
    }
}
