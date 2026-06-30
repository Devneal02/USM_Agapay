<?php

namespace App\Http\Controllers\Ticket;

use App\Domain\Ticket\Services\TicketService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Ticket\CommentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request, string $ticket): JsonResponse
    {
        $ticket = $this->tickets->findVisible($request->user(), $ticket);

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $comments = $ticket->comments()
            ->with('user')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'data' => CommentResource::collection($comments->items()),
            'current_page' => $comments->currentPage(),
            'last_page' => $comments->lastPage(),
            'per_page' => $comments->perPage(),
            'total' => $comments->total(),
        ]);
    }
}
