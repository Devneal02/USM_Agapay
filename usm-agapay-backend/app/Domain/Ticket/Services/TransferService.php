<?php

namespace App\Domain\Ticket\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Domain\Office\Services\OfficeScheduleService;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketTransfer;
use App\Events\NotificationSent;
use App\Events\TicketStatusChanged;
use App\Events\TicketUpdated;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class TransferService
{
    public function __construct(
        private readonly OfficeScheduleService $officeSchedule,
    ) {}
    public function transfer(User $transferredBy, string $ticketId, int $destinationServiceId, string $reason): Ticket
    {
        return DB::transaction(function () use ($transferredBy, $ticketId, $destinationServiceId, $reason): Ticket {
            /** @var Ticket $ticket */
            $ticket = Ticket::query()
                ->whereIn('current_office_id', $transferredBy->offices()->pluck('offices.id'))
                ->whereKey($ticketId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ticket->status !== 'submitted') {
                throw new ConflictHttpException('Only submitted tickets can be transferred. A ticket that is already open or in progress must be returned to submitted status first.');
            }

            $this->officeSchedule->ensureOfficeIsOpen((int) $ticket->current_office_id, $transferredBy);

            if ((int) $ticket->service_id === $destinationServiceId) {
                throw ValidationException::withMessages([
                    'destination_service_id' => 'Destination service must be different from the current service.',
                ]);
            }

            $destinationService = Service::query()
                ->with('office')
                ->whereKey($destinationServiceId)
                ->where('active', true)
                ->first();

            if (! $destinationService || ! $destinationService->office?->active) {
                throw ValidationException::withMessages([
                    'destination_service_id' => 'Destination service is not active.',
                ]);
            }

            // Both the sending office (current_office) and the receiving
            // office must be open during office hours.
            $this->officeSchedule->ensureOfficeIsOpen((int) $ticket->current_office_id, $transferredBy);
            $this->officeSchedule->ensureOfficeIsOpen((int) $destinationService->office_id, $transferredBy);

            $originServiceId = (int) $ticket->service_id;
            $originOfficeId = (int) $ticket->current_office_id;
            $destinationOfficeId = (int) $destinationService->office_id;
            $previousStatus = $ticket->status;

            $ticket->assignment()->delete();
            $ticket->claim()->delete();

            TicketTransfer::create([
                'ticket_id' => $ticket->id,
                'origin_service_id' => $originServiceId,
                'origin_office_id' => $originOfficeId,
                'destination_service_id' => $destinationService->id,
                'destination_office_id' => $destinationOfficeId,
                'transfer_reason' => $reason,
                'transferred_by' => $transferredBy->id,
            ]);

            $ticket->update([
                'service_id' => $destinationService->id,
                'office_id' => $destinationOfficeId,
                'current_office_id' => $destinationOfficeId,
                'status' => 'submitted',
                'transfer_count' => $ticket->transfer_count + 1,
            ]);

            $activityPayload = [
                'old_status' => $previousStatus,
                'new_status' => 'submitted',
                'origin_office_id' => $originOfficeId,
                'destination_office_id' => $destinationOfficeId,
                'origin_service_id' => $originServiceId,
                'destination_service_id' => $destinationService->id,
                'reason' => $reason,
            ];

            $ticket->activities()->create([
                'action' => 'ticket.transferred',
                'actor_id' => $transferredBy->id,
                'payload' => $activityPayload,
            ]);

            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $transferredBy->id,
                'action' => 'ticket.transferred',
                'module' => 'Tickets',
                'description' => 'Transferred ticket to another office',
                'entity_type' => 'Ticket',
                'entity_id' => $ticket->id,
                'payload' => $activityPayload,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            $recipientIds = collect([$ticket->client_id]);
            
            $officeUsers = User::query()
                ->where('status', 'active')
                ->permission(['tickets.open', 'tickets.resolve'])
                ->whereHas('offices', fn (Builder $query) => $query->whereKey($destinationOfficeId))
                ->pluck('id');
                
            $recipientIds = $recipientIds->merge($officeUsers)->unique()->reject(fn ($id) => (int)$id === (int)$transferredBy->id);

            $recipientIds->each(function ($userId) use ($ticket, $destinationService) {
                $notification = Notification::create([
                    'id' => (string) Str::uuid(),
                    'user_id' => $userId,
                    'type' => 'ticket.transferred',
                    'data' => [
                        'ticket_id' => $ticket->id,
                        'title' => $ticket->title,
                        'status' => 'submitted',
                        'action' => 'ticket.transferred',
                        'message' => "Ticket has been transferred to {$destinationService->office->name} - {$destinationService->name}.",
                        'action_url' => "/tickets/{$ticket->id}",
                        'payload' => [
                            'service' => $ticket->service?->name ?? 'Unknown Service',
                            'priority' => ucfirst($ticket->service?->priority_level ?? 'Normal'),
                        ],
                    ],
                ]);

                event(new NotificationSent($notification));
            });

            $ticket = $this->loadTicket($ticket->refresh());

            event(new TicketStatusChanged($ticket, 'submitted'));
            event(new TicketUpdated($ticket));

            return $ticket;
        });
    }

    public function getHistory(User $user, string $ticketId, int $perPage = 15): LengthAwarePaginator
    {
        $this->visibleTicketsQuery($user)->findOrFail($ticketId);

        return TicketTransfer::with(['originService', 'destinationService', 'originOffice', 'destinationOffice', 'transferredBy'])
            ->where('ticket_id', $ticketId)
            ->orderByDesc('transferred_at')
            ->paginate($perPage);
    }

    private function visibleTicketsQuery(User $user): Builder
    {
        $query = Ticket::query();

        return match ($user->role) {
            'system_admin' => $query,
            'office_admin' => $query->where(function (Builder $q) use ($user) {
                $q->whereIn('current_office_id', $user->offices()->pluck('offices.id'));
            }),
            'service_staff' => $query->where(function (Builder $q) use ($user) {
                $q->where('client_id', $user->id)
                  ->orWhereHas('assignment', fn (Builder $a) => $a->where('staff_id', $user->id));
            }),
            default => $query->where('client_id', $user->id),
        };
    }

    private function loadTicket(Ticket $ticket): Ticket
    {
        return $ticket->load([
            'client',
            'service',
            'office',
            'originOffice',
            'currentOffice',
            'assignment.staff',
            'assignment.assignedBy',
            'transfers.originService',
            'transfers.destinationService',
            'transfers.originOffice',
            'transfers.destinationOffice',
            'transfers.transferredBy',
            'activities.actor',
        ]);
    }
}
