<?php

namespace App\Http\Controllers\Ticket;

use App\Domain\Ticket\Models\TicketComment;
use App\Domain\Ticket\Services\TicketReadService;
use App\Domain\Ticket\Services\TicketService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Ticket\CommentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly TicketReadService $reads,
    ) {}

    public function index(Request $request, string $ticket): JsonResponse
    {
        $ticket = $this->tickets->findVisible($request->user(), $ticket);

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $comments = $ticket->comments()
            ->with(['user' => fn ($q) => $q->withTrashed()])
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

    public function markDelivered(Request $request, string $ticket, string $comment): JsonResponse
    {
        $ticket = $this->tickets->findVisible($request->user(), $ticket);

        $commentModel = $ticket->comments()
            ->whereKey($comment)
            ->firstOrFail();

        if ($commentModel->user_id !== $request->user()->id && $commentModel->delivered_at === null) {
            $commentModel->forceFill(['delivered_at' => now()])->save();
        }

        return response()->json([
            'id' => $commentModel->id,
            'delivered_at' => $commentModel->fresh()?->delivered_at?->toISOString(),
        ]);
    }

    public function markSeen(Request $request, string $ticket, string $comment): JsonResponse
    {
        $ticket = $this->tickets->findVisible($request->user(), $ticket);

        $commentModel = $ticket->comments()
            ->whereKey($comment)
            ->firstOrFail();

        // System admins may view any discussion; their reads are never
        // recorded so messages are not marked seen by oversight staff.
        if (! $request->user()->isSystemAdmin() && $commentModel->user_id !== $request->user()->id) {
            $commentModel->forceFill([
                'delivered_at' => $commentModel->delivered_at ?? now(),
                'seen_at' => $commentModel->seen_at ?? now(),
            ])->save();

            $this->reads->markCommentSeen($commentModel, $request->user());
        }

        return response()->json([
            'id' => $commentModel->id,
            'delivered_at' => $commentModel->fresh()?->delivered_at?->toISOString(),
            'seen_at' => $commentModel->fresh()?->seen_at?->toISOString(),
        ]);
    }

    /**
     * GET /api/tickets/{ticket}/comments/{comment}/seen-by
     *
     * List the users who have read the comment, oldest read first.
     */
    public function seenBy(Request $request, string $ticket, string $comment): JsonResponse
    {
        $ticket = $this->tickets->findVisible($request->user(), $ticket);

        $commentModel = $ticket->comments()
            ->whereKey($comment)
            ->firstOrFail();

        return response()->json([
            'data' => $this->reads->readersOf($commentModel),
        ]);
    }

    private function markAsSeen(array $comments, $user): void
    {
        if ($user->isSystemAdmin()) {
            return;
        }

        $now = now();
        $ids = [];
        foreach ($comments as $comment) {
            if ($comment->user_id === $user->id) {
                continue;
            }

            $this->reads->markCommentSeen($comment, $user);

            if ($comment->seen_at === null) {
                $ids[] = $comment->id;
            }
        }
        if ($ids !== []) {
            TicketComment::whereIn('id', $ids)->update(['seen_at' => $now]);
        }
    }
}
