<?php

namespace App\Http\Resources\Ticket;

use App\Domain\ARTA\Services\ARTADateCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'transfer_count' => $this->transfer_count,
            'cancellation_reason' => $this->cancellation_reason,
            'resolution_note' => $this->resolution_note,
            'resolved_at' => $this->resolved_at?->toISOString(),
            'closed_at' => $this->closed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'client_id' => $this->client_id,
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'email' => $this->client->email,
            ]),
            'service' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->id,
                'name' => $this->service->name,
                'arta_classification' => $this->service->arta_classification,
                'priority_level' => $this->service->priority_level,
            ]),
            'office' => $this->whenLoaded('office', fn () => $this->officePayload($this->office)),
            'origin_office' => $this->whenLoaded('originOffice', fn () => $this->officePayload($this->originOffice)),
            'current_office' => $this->whenLoaded('currentOffice', fn () => $this->officePayload($this->currentOffice)),
            'arta_metric' => $this->whenLoaded('artaMetric', fn () => $this->artaMetricPayload()),
            'assignment' => $this->whenLoaded('assignment', fn () => $this->assignmentPayload()),
            'comments' => $this->whenLoaded('comments', fn () => $this->comments->map(fn ($comment) => [
                'id' => $comment->id,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toISOString(),
                'delivered_at' => $comment->delivered_at?->toISOString(),
                'seen_at' => $comment->seen_at?->toISOString(),
                'user' => $comment->relationLoaded('user') && $comment->user ? [
                    'id' => $comment->user->id,
                    'name' => $comment->user->name,
                    'role' => $comment->user->role,
                    'avatar_url' => $comment->user->avatar_path
                        ? \Illuminate\Support\Facades\Storage::url($comment->user->avatar_path)
                        : $comment->user->google_avatar_url,
                ] : null,
            ])->values()),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($attachment) => [
                'id' => $attachment->id,
                'user_id' => $attachment->user_id,
                'filename' => $attachment->filename,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size_bytes' => $attachment->size_bytes,
                'created_at' => $attachment->created_at?->toISOString(),
                'user' => $attachment->relationLoaded('user') && $attachment->user ? [
                    'id' => $attachment->user->id,
                    'name' => $attachment->user->name,
                    'role' => $attachment->user->role,
                    'avatar_url' => $attachment->user->avatar_path
                        ? \Illuminate\Support\Facades\Storage::url($attachment->user->avatar_path)
                        : $attachment->user->google_avatar_url,
                ] : null,
            ])->values()),
            'transfers' => $this->whenLoaded('transfers', fn () => $this->transfers->map(fn ($transfer) => [
                'id' => $transfer->id,
                'transfer_reason' => $transfer->transfer_reason,
                'transferred_at' => $transfer->transferred_at?->toISOString(),
                'from_office' => $transfer->relationLoaded('originOffice') ? $this->officePayload($transfer->originOffice) : null,
                'to_office' => $transfer->relationLoaded('destinationOffice') ? $this->officePayload($transfer->destinationOffice) : null,
                'origin_office' => $transfer->relationLoaded('originOffice') ? $this->officePayload($transfer->originOffice) : null,
                'destination_office' => $transfer->relationLoaded('destinationOffice') ? $this->officePayload($transfer->destinationOffice) : null,
                'origin_service' => $transfer->relationLoaded('originService') && $transfer->originService ? [
                    'id' => $transfer->originService->id,
                    'name' => $transfer->originService->name,
                ] : null,
                'destination_service' => $transfer->relationLoaded('destinationService') && $transfer->destinationService ? [
                    'id' => $transfer->destinationService->id,
                    'name' => $transfer->destinationService->name,
                ] : null,
                'transferred_by' => $transfer->relationLoaded('transferredBy') ? [
                    'id' => $transfer->transferredBy->id,
                    'name' => $transfer->transferredBy->name,
                    'role' => $transfer->transferredBy->role,
                ] : null,
            ])->values()),
            'activities' => $this->whenLoaded('activities', fn () => $this->activities->map(fn ($activity) => [
                'id' => $activity->id,
                'action' => $activity->action,
                'payload' => $activity->payload,
                'created_at' => $activity->created_at?->toISOString(),
                'actor' => $activity->relationLoaded('actor') && $activity->actor ? [
                    'id' => $activity->actor->id,
                    'name' => $activity->actor->name,
                    'role' => $activity->actor->role,
                    'avatar_url' => $activity->actor->avatar_path
                        ? \Illuminate\Support\Facades\Storage::url($activity->actor->avatar_path)
                        : $activity->actor->google_avatar_url,
                ] : null,
            ])->values()),
            'evaluation' => $this->whenLoaded('evaluation', fn () => [
                'id' => $this->evaluation->id,
                'template_id' => $this->evaluation->template_id,
                'submitted_at' => $this->evaluation->submitted_at?->toISOString(),
            ]),
        ];
    }

    private function officePayload(mixed $office): ?array
    {
        if (! $office) {
            return null;
        }

        return [
            'id' => $office->id,
            'name' => $office->name,
            'code' => $office->code,
        ];
    }

    private function artaMetricPayload(): ?array
    {
        if (! $this->artaMetric) {
            return null;
        }

        return [
            'start_date' => $this->artaMetric->start_date?->toISOString(),
            'due_date' => $this->artaMetric->due_date?->toISOString(),
            'remaining_time' => (float) app(ARTADateCalculator::class)->getRemainingWorkingHours(
                $this->current_office_id ?? $this->office_id,
                CarbonImmutable::now(),
                $this->artaMetric->due_date,
            ),
            'breached' => $this->artaMetric->breached,
            'warned_at' => $this->artaMetric->warned_at?->toISOString(),
        ];
    }

    private function assignmentPayload(): ?array
    {
        if (! $this->assignment) {
            return null;
        }

        return [
            'assigned_at' => $this->assignment->assigned_at?->toISOString(),
            'reassigned_at' => $this->assignment->reassigned_at?->toISOString(),
            'staff' => $this->assignment->relationLoaded('staff') && $this->assignment->staff ? [
                'id' => $this->assignment->staff->id,
                'name' => $this->assignment->staff->name,
                'email' => $this->assignment->staff->email,
                'role' => $this->assignment->staff->role,
            ] : null,
            'assigned_by' => $this->assignment->relationLoaded('assignedBy') && $this->assignment->assignedBy ? [
                'id' => $this->assignment->assignedBy->id,
                'name' => $this->assignment->assignedBy->name,
                'role' => $this->assignment->assignedBy->role,
            ] : null,
        ];
    }
}
