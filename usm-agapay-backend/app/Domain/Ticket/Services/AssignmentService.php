<?php

namespace App\Domain\Ticket\Services;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Domain\ARTA\Services\ARTADateCalculator;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Domain\Ticket\Models\Ticket;
use App\Events\NotificationSent;
use App\Events\TicketAssigned;
use App\Events\TicketStatusChanged;
use App\Events\TicketUpdated;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AssignmentService
{
    private const ASSIGNABLE_STATUSES = [
        'submitted',
        'open',
    ];

    /**
     * Office admin assigns a ticket to a staff member.
     */
    public function assign(User $admin, string $ticketId, int $staffId): Ticket
    {
        return DB::transaction(function () use ($admin, $ticketId, $staffId): Ticket {
            $ticket = $this->lockTicketForOffice($admin, $ticketId);

            if (! in_array($ticket->status, self::ASSIGNABLE_STATUSES, true)) {
                throw new ConflictHttpException(
                    'Ticket cannot be assigned from its current status. Expected: submitted, open.'
                );
            }

            if ($ticket->assignment()->exists()) {
                throw new ConflictHttpException('Ticket is already assigned. Use reassign instead.');
            }

            $staff = $this->validateStaffForOffice($staffId, $ticket);

            $previousStatus = $ticket->status;

            $ticket->assignment()->create([
                'staff_id' => $staff->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
            ]);

            $this->ensureArtaMetric($ticket);

            $ticket->update([
                'status' => 'in_progress',
            ]);

            $this->recordActivity($ticket, $admin, 'ticket.assigned', [
                'new_status' => 'in_progress',
                'staff_id' => $staff->id,
                'assigned_by' => $admin->id,
            ]);

            $this->notifyStaff(
                $staff,
                $ticket,
                "You have been assigned ticket #TKT-{$ticket->id}",
                'ticket.assigned',
            );

            $this->notifyClient(
                $ticket,
                'Your ticket has been assigned to a staff member',
                'ticket.assigned',
            );

            $ticket = $this->loadTicket($ticket->refresh());
            event(new TicketAssigned($ticket, $staff->id));

            return $ticket;
        });
    }

    /**
     * Office admin reassigns a ticket to a different staff member.
     */
    public function reassign(User $admin, string $ticketId, int $newStaffId): Ticket
    {
        return DB::transaction(function () use ($admin, $ticketId, $newStaffId): Ticket {
            $ticket = $this->lockTicketForOffice($admin, $ticketId);

            $assignment = $ticket->assignment()->lockForUpdate()->first();

            if (! $assignment) {
                throw new ConflictHttpException('Ticket has no current assignment. Use assign instead.');
            }

            if ((int) $assignment->staff_id === $newStaffId) {
                throw ValidationException::withMessages([
                    'staff_id' => 'The ticket is already assigned to this staff member.',
                ]);
            }

            $newStaff = $this->validateStaffForOffice($newStaffId, $ticket);
            $oldStaffId = (int) $assignment->staff_id;

            $assignment->update([
                'staff_id' => $newStaff->id,
                'reassigned_at' => now(),
            ]);

            $previousStatus = $ticket->status;
            if ($previousStatus !== 'in_progress') {
                $ticket->update(['status' => 'in_progress']);
            }

            $this->ensureArtaMetric($ticket);

            $this->recordActivity($ticket, $admin, 'ticket.reassigned', [
                'old_staff_id' => $oldStaffId,
                'new_staff_id' => $newStaff->id,
                'reassigned_by' => $admin->id,
                'new_status' => 'in_progress',
            ]);

            $this->notifyStaff(
                $newStaff,
                $ticket,
                "You have been assigned ticket #TKT-{$ticket->id} (reassigned)",
                'ticket.reassigned',
            );

            $this->notifyClient(
                $ticket,
                'Your ticket has been reassigned to a different staff member',
                'ticket.reassigned',
            );

            $ticket = $this->loadTicket($ticket->refresh());
            event(new TicketAssigned($ticket, $newStaff->id));

            return $ticket;
        });
    }

    /**
     * Paginated list of all tickets for the office admin's office(s).
     *
     * @param  array<string, mixed>  $filters
     */
    public function listForOffice(User $admin, array $filters, array $statuses, int $perPage): LengthAwarePaginator
    {
        $officeIds = $admin->offices()->pluck('offices.id');

        $query = Ticket::query()
            ->with([
                'client' => fn ($q) => $q->withTrashed(),
                'service',
                'office',
                'originOffice',
                'currentOffice',
                'artaMetric',
                'claim.claimedBy' => fn ($q) => $q->withTrashed(),
                'assignment.staff' => fn ($q) => $q->withTrashed(),
                'assignment.assignedBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest();

        // The office queue is membership-scoped for every role. Global ticket
        // oversight remains available through the main tickets endpoint.
        $query->whereIn('current_office_id', $officeIds);
        if (! empty($filters['office_id'])) {
            $query->where('current_office_id', $filters['office_id']);
        }

        // Filter by status
        if ($statuses !== []) {
            $query->whereIn('status', $statuses);
        }

        // Filter by assigned staff
        if (! empty($filters['assigned_staff_id'])) {
            $query->whereHas('assignment', function (Builder $q) use ($filters): void {
                $q->where('staff_id', $filters['assigned_staff_id']);
            });
        }

        // Filter by ARTA status
        if (! empty($filters['arta_status'])) {
            $this->applyArtaStatusFilter($query, $filters['arta_status']);
        }

        // Search
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Paginated list of tickets assigned to the authenticated staff member.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listForStaff(User $staff, array $filters, array $statuses, int $perPage): LengthAwarePaginator
    {
        $query = Ticket::query()
            ->with([
                'client' => fn ($q) => $q->withTrashed(),
                'service',
                'office',
                'originOffice',
                'currentOffice',
                'artaMetric',
                'assignment.staff' => fn ($q) => $q->withTrashed(),
                'assignment.assignedBy' => fn ($q) => $q->withTrashed(),
            ])
            ->whereHas('assignment', function (Builder $q) use ($staff): void {
                $q->where('staff_id', $staff->id);
            })
            ->latest();

        if ($statuses !== []) {
            $query->whereIn('status', $statuses);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    // ── Private helpers ──────────────────────────────────────────────

    private function lockTicketForOffice(User $admin, string $ticketId): Ticket
    {
        $query = Ticket::query()->with('claim', 'assignment');

        if (! $admin->isSystemAdmin()) {
            $officeIds = $admin->offices()->pluck('offices.id');
            $query->whereIn('current_office_id', $officeIds);
        }

        $ticket = $query->lockForUpdate()->findOrFail($ticketId);

        return $ticket;
    }

    private function validateStaffForOffice(int $staffId, Ticket $ticket): User
    {
        $staff = User::query()
            ->permission('tickets.resolve')
            ->whereIn('status', ['active', 'warning'])
            ->findOrFail($staffId);

        $staffBelongsToOffice = $staff->offices()
            ->whereKey($ticket->current_office_id)
            ->exists();

        if (! $staffBelongsToOffice) {
            throw ValidationException::withMessages([
                'staff_id' => 'The selected staff member does not belong to this ticket\'s office.',
            ]);
        }

        return $staff;
    }

    private function applyArtaStatusFilter(Builder $query, string $artaStatus): void
    {
        $query->whereHas('artaMetric', function (Builder $q) use ($artaStatus): void {
            match ($artaStatus) {
                'breach' => $q->where('breached', true),
                'warning' => $q->where('breached', false)->where('remaining_time', '<=', 24),
                'on_track' => $q->where('breached', false)->where('remaining_time', '>', 24),
                default => null,
            };
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function recordActivity(Ticket $ticket, User $actor, string $action, array $payload): void
    {
        $ticket->activities()->create([
            'actor_id' => $actor->id,
            'action' => $action,
            'payload' => $payload,
        ]);

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $actor->id,
            'action' => $action,
            'module' => 'Tickets',
            'description' => match ($action) {
                'ticket.assigned' => 'Assigned ticket to staff',
                'ticket.reassigned' => 'Reassigned ticket to another staff',
                'ticket.unassigned' => 'Unassigned ticket from staff',
                default => 'Updated ticket assignment',
            },
            'entity_type' => 'Ticket',
            'entity_id' => $ticket->id,
            'payload' => $payload,
            'created_at' => now(),
        ]);

        $freshTicket = $this->loadTicket($ticket->refresh());
        event(new TicketUpdated($freshTicket));

        if (array_key_exists('new_status', $payload)) {
            event(new TicketStatusChanged($freshTicket, (string) $payload['new_status']));
        }
    }

    private function notifyStaff(User $staff, Ticket $ticket, string $message, string $action): void
    {
        $notification = Notification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $staff->id,
            'type' => $action,
            'data' => [
                'ticket_id' => $ticket->id,
                'title' => $ticket->title,
                'status' => $ticket->status,
                'message' => $message,
                'payload' => [
                    'service' => $ticket->service?->name ?? 'Unknown Service',
                    'priority' => ucfirst($ticket->service?->priority_level ?? 'Normal'),
                ],
            ],
        ]);

        event(new NotificationSent($notification));
    }

    private function notifyClient(Ticket $ticket, string $message, string $action): void
    {
        $notification = Notification::create([
            'id' => (string) Str::uuid(),
            'user_id' => (int) $ticket->client_id,
            'type' => $action,
            'data' => [
                'ticket_id' => $ticket->id,
                'title' => $ticket->title,
                'status' => $ticket->status,
                'message' => $message,
                'payload' => [
                    'service' => $ticket->service?->name ?? 'Unknown Service',
                    'priority' => ucfirst($ticket->service?->priority_level ?? 'Normal'),
                ],
            ],
        ]);

        event(new NotificationSent($notification));
    }

    private function ensureArtaMetric(Ticket $ticket): void
    {
        if ($ticket->artaMetric()->exists()) {
            return;
        }

        $ticket->load('service');
        $service = $ticket->service;

        if (! $service?->arta_classification) {
            return;
        }

        $calculator = app(ARTADateCalculator::class);
        $startDate = now();
        $dates = $calculator->calculate($service->office_id, $startDate, $service->arta_classification);

        $ticket->artaMetric()->create([
            'start_date' => $startDate,
            'due_date' => $dates->due_date,
            'remaining_time' => $calculator->getRemainingWorkingHours($service->office_id, $startDate, $dates->due_date),
            'breached' => false,
            'arta_classification' => $service->arta_classification,
        ]);
    }

    private function loadTicket(Ticket $ticket): Ticket
    {
        return $ticket->load([
            'client' => fn ($q) => $q->withTrashed(),
            'service',
            'office',
            'originOffice',
            'currentOffice',
            'artaMetric',
            'claim.claimedBy' => fn ($q) => $q->withTrashed(),
            'assignment.staff' => fn ($q) => $q->withTrashed(),
            'assignment.assignedBy' => fn ($q) => $q->withTrashed(),
            'comments.user' => fn ($q) => $q->withTrashed(),
            'attachments.user' => fn ($q) => $q->withTrashed(),
            'transfers.originOffice',
            'transfers.destinationOffice',
            'transfers.originService',
            'transfers.destinationService',
            'transfers.transferredBy' => fn ($q) => $q->withTrashed(),
            'activities.actor' => fn ($q) => $q->withTrashed(),
        ]);
    }
}
