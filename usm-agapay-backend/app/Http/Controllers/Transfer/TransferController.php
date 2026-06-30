<?php

namespace App\Http\Controllers\Transfer;

use App\Domain\Ticket\Services\TransferService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\TransferTicketRequest;
use App\Http\Resources\Ticket\TicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    public function __construct(private readonly TransferService $transferService) {}

    public function transfer(TransferTicketRequest $request, string $ticket): JsonResponse
    {
        $ticketModel = $this->transferService->transfer(
            $request->user(),
            $ticket,
            (int) $request->validated('destination_service_id'),
            $request->validated('transfer_reason')
        );

        return (new TicketResource($ticketModel))->response();
    }

    public function history(Request $request, string $ticket): JsonResponse
    {
        $paginator = $this->transferService->getHistory(
            $request->user(),
            $ticket,
            (int) $request->integer('per_page', 15)
        );

        return response()->json($paginator);
    }
}
