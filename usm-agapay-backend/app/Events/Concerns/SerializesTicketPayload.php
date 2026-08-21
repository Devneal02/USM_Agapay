<?php

namespace App\Events\Concerns;

use App\Domain\Ticket\Models\Ticket;
use App\Domain\Auth\Models\User;

trait SerializesTicketPayload
{
    /**
     * Compute the avatar URL for a User model.
     */
    private function userAvatarUrl(User $user): ?string
    {
        return $user->avatar_path
            ? \Illuminate\Support\Facades\Storage::url($user->avatar_path)
            : $user->google_avatar_url;
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketPayload(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'status' => $ticket->status,
            'transfer_count' => $ticket->transfer_count,
            'resolved_at' => $ticket->resolved_at?->toISOString(),
            'closed_at' => $ticket->closed_at?->toISOString(),
            'updated_at' => $ticket->updated_at?->toISOString(),
            'service' => $ticket->relationLoaded('service') && $ticket->service ? [
                'id' => $ticket->service->id,
                'name' => $ticket->service->name,
                'arta_classification' => $ticket->service->arta_classification,
                'priority_level' => $ticket->service->priority_level,
            ] : null,
            'current_office' => $ticket->relationLoaded('currentOffice') && $ticket->currentOffice ? [
                'id' => $ticket->currentOffice->id,
                'name' => $ticket->currentOffice->name,
                'code' => $ticket->currentOffice->code,
            ] : null,
            'claim' => $ticket->relationLoaded('claim') && $ticket->claim ? [
                'claimed_at' => $ticket->claim->claimed_at?->toISOString(),
                'claimed_by' => $ticket->claim->relationLoaded('claimedBy') && $ticket->claim->claimedBy ? [
                    'id' => $ticket->claim->claimedBy->id,
                    'name' => $ticket->claim->claimedBy->name,
                    'email' => $ticket->claim->claimedBy->email,
                    'role' => $ticket->claim->claimedBy->role,
                    'avatar_url' => $this->userAvatarUrl($ticket->claim->claimedBy),
                ] : null,
            ] : null,
            'activities' => $ticket->relationLoaded('activities') ? $ticket->activities->map(fn ($activity) => [
                'id' => $activity->id,
                'action' => $activity->action,
                'payload' => $activity->payload,
                'created_at' => $activity->created_at?->toISOString(),
                'actor' => $activity->relationLoaded('actor') && $activity->actor ? [
                    'id' => $activity->actor->id,
                    'name' => $activity->actor->name,
                    'role' => $activity->actor->role,
                    'avatar_url' => $this->userAvatarUrl($activity->actor),
                ] : null,
            ])->values() : null,
            'comments' => $ticket->relationLoaded('comments') ? $ticket->comments->map(fn ($comment) => [
                'id' => $comment->id,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toISOString(),
                'delivered_at' => $comment->delivered_at?->toISOString(),
                'seen_at' => $comment->seen_at?->toISOString(),
                'user' => $comment->relationLoaded('user') && $comment->user ? [
                    'id' => $comment->user->id,
                    'name' => $comment->user->name,
                    'role' => $comment->user->role,
                    'avatar_url' => $this->userAvatarUrl($comment->user),
                ] : null,
            ])->values() : null,
            'attachments' => $ticket->relationLoaded('attachments') ? $ticket->attachments->map(fn ($attachment) => [
                'id' => $attachment->id,
                'filename' => $attachment->filename,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size_bytes' => $attachment->size_bytes,
                'created_at' => $attachment->created_at?->toISOString(),
                'user' => $attachment->relationLoaded('user') && $attachment->user ? [
                    'id' => $attachment->user->id,
                    'name' => $attachment->user->name,
                    'role' => $attachment->user->role,
                    'avatar_url' => $this->userAvatarUrl($attachment->user),
                ] : null,
            ])->values() : null,
        ];
    }
}
