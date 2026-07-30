<?php

namespace App\Http\Controllers\Ticket;

use App\Domain\Ticket\Models\TicketComment;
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

        // Mark comments as seen by the current user
        $this->markAsSeen($comments->items(), $request->user());

        return response()->json([
            'data' => CommentResource::collection($comments->items()),
            'current_page' => $comments->currentPage(),
            'last_page' => $comments->lastPage(),
            'per_page' => $comments->perPage(),
            'total' => $comments->total(),
        ]);
    }

    private function markAsSeen(array $comments, $user): void
    {
        $now = now();
        $ids = [];
        foreach ($comments as $comment) {
            if ($comment->user_id !== $user->id && $comment->seen_at === null) {
                $ids[] = $comment->id;
            }
        }
        if ($ids !== []) {
            TicketComment::whereIn('id', $ids)->update(['seen_at' => $now]);
        }
    }
}
