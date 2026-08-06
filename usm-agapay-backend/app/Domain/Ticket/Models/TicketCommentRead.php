<?php

namespace App\Domain\Ticket\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-user "seen" record for a ticket comment (message read receipt).
 *
 * Unlike the single-column `ticket_comments.seen_at` — which records the
 * last time any participant viewed the comment — this table records every
 * user who has read it, enabling a "Seen by ..." list.
 */
class TicketCommentRead extends Model
{
    protected $fillable = [
        'ticket_comment_id',
        'user_id',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(TicketComment::class, 'ticket_comment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
