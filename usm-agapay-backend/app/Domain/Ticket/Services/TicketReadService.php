<?php

namespace App\Domain\Ticket\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\TicketComment;
use App\Domain\Ticket\Models\TicketCommentRead;

/**
 * Tracks per-user read receipts for ticket discussion comments.
 *
 * The legacy single-column `ticket_comments.seen_at` / `delivered_at`
 * timestamps are still written by callers and drive the sender's
 * "Sent → Delivered → Seen" indicator; this service additionally records
 * exactly who has read each message so the sender can see the full list.
 */
class TicketReadService
{
    /**
     * Record that the given user has read the comment.
     *
     * A user never records a read of their own comment. Repeated reads
     * refresh the read_at timestamp instead of creating duplicate rows.
     */
    public function markCommentSeen(TicketComment $comment, User $user): TicketCommentRead
    {
        // System admin reads are never recorded; their oversight view of a
        // discussion must not mark messages as seen or appear among readers.
        if ($user->isSystemAdmin()) {
            return TicketCommentRead::query()
                ->where('ticket_comment_id', $comment->id)
                ->where('user_id', $user->id)
                ->firstOrNew();
        }

        if ((int) $comment->user_id === (int) $user->id) {
            return TicketCommentRead::query()
                ->where('ticket_comment_id', $comment->id)
                ->where('user_id', $user->id)
                ->firstOrNew();
        }

        $read = TicketCommentRead::firstOrNew([
            'ticket_comment_id' => $comment->id,
            'user_id' => $user->id,
        ]);

        $read->read_at = now();
        $read->save();

        return $read;
    }

    /**
     * @return array<int, array{user_id: int, name: string, role: ?string, read_at: ?string}>
     */
    public function readersOf(TicketComment $comment): array
    {
        return $comment->reads()
            ->with('user')
            ->orderBy('read_at')
            ->get()
            ->filter(fn (TicketCommentRead $read) => $read->user?->role !== 'system_admin')
            ->map(fn (TicketCommentRead $read) => [
                'user_id' => (int) $read->user_id,
                'name' => $read->user?->name ?? 'Deleted user',
                'role' => $read->user?->role,
                'read_at' => $read->read_at?->toISOString(),
            ])
            ->values()
            ->all();
    }
}
