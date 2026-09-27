<?php

namespace App\Domain\Ticket\Services;

use App\Domain\ARTA\Services\ARTADateCalculator;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeFlag;
use App\Domain\Office\Services\OfficeScheduleService;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketComment;
use App\Events\NotificationSent;
use App\Events\TicketStatusChanged;
use App\Events\TicketUpdated;
use App\Services\FileUploadSecurity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class TicketService
{
    private const OPEN_STATUSES = [
        'submitted',
        'open',
        'in_progress',
        'resolved',
        'waiting_for_evaluation',
    ];

    public function __construct(
        private readonly ARTADateCalculator $artaCalculator,
        private readonly FileUploadSecurity $fileSecurity,
        private readonly OfficeScheduleService $officeSchedule,
        private readonly TicketReadService $reads,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $statuses
     */
    public function listFor(User $user, array $filters, array $statuses, int $perPage): LengthAwarePaginator
    {
        $query = $this->visibleTicketsQuery($user)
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
            ->latest();

        $this->applyFilters($query, $filters, $statuses);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForClient(User $client, array $data): Ticket
    {
        if (! $client->hasPermissionTo('tickets.create')) {
            throw ValidationException::withMessages([
                'role' => 'Only client accounts can create tickets.',
            ]);
        }

        $this->ensureClientCanCreateTicket($client);

        $service = UniversityService::query()
            ->with('office')
            ->whereKey($data['service_id'])
            ->where('active', true)
            ->first();

        if (! $service || ! $service->office?->active) {
            throw ValidationException::withMessages([
                'service_id' => 'The selected service is unavailable.',
            ]);
        }

        $this->officeSchedule->ensureOfficeIsOpen($service->office_id);

        return DB::transaction(function () use ($client, $data, $service): Ticket {
            $ticket = Ticket::create([
                'id' => (string) Str::ulid(),
                'client_id' => $client->id,
                'office_id' => $service->office_id,
                'service_id' => $service->id,
                'origin_office_id' => $service->office_id,
                'current_office_id' => $service->office_id,
                'title' => $data['title'],
                'description' => $data['description'],
                'status' => 'submitted',
            ]);

            if (!empty($data['files'])) {
                foreach ($data['files'] as $file) {
                    $extension = strtolower($file->getClientOriginalExtension());
                    $filename = (string) Str::uuid().($extension ? ".{$extension}" : '');
                    $path = "ticket-attachments/{$ticket->id}";
                    $storedPath = Storage::disk(config('filesystems.default'))->putFileAs($path, $file, $filename);

                    if (! $storedPath) {
                        Log::warning('TicketService: attachment upload returned empty', [
                            'ticket_id' => $ticket->id,
                            'filename' => $file->getClientOriginalName(),
                            'disk' => config('filesystems.default'),
                        ]);
                        throw ValidationException::withMessages([
                            'files' => 'Attachment upload failed. The storage service may be unavailable. Please try again in a moment.',
                        ]);
                    }

                    $ticket->attachments()->create([
                        'user_id' => $client->id,
                        'filename' => $filename,
                        'original_name' => \App\Http\Middleware\InputSanitization::sanitizeFilename($file->getClientOriginalName()),
                        'mime_type' => (string) $file->getMimeType(),
                        'size_bytes' => (int) $file->getSize(),
                        'path' => $storedPath,
                    ]);
                }
            }

            $startDate = now();
            $dates = $this->artaCalculator->calculate($service->office_id, $startDate, $service->arta_classification);
            $ticket->artaMetric()->create([
                'start_date' => $startDate,
                'due_date' => $dates->due_date,
                'remaining_time' => $this->artaCalculator->getRemainingWorkingHours($service->office_id, $startDate, $dates->due_date),
                'breached' => false,
                'arta_classification' => $service->arta_classification,
            ]);

            $this->recordActivity($ticket, $client, 'ticket.created', [
                'service_id' => $service->id,
                'office_id' => $service->office_id,
                'status' => 'submitted',
                'arta_target_hours' => $this->artaCalculator->targetWorkingHours($service->arta_classification),
            ]);

            return $this->loadTicket($ticket);
        });
    }

    public function findVisible(User $user, string $ticketId): Ticket
    {
        return $this->visibleTicketsQuery($user)
            ->with([
                'client' => fn ($q) => $q->withTrashed(),
                'service',
                'office',
                'originOffice',
                'currentOffice',
                'artaMetric',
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
            ])
            ->findOrFail($ticketId);
    }

    public function markCommentsAsSeen(User $user, Ticket $ticket): void
    {
        // System admins may read any discussion without marking replies seen.
        if ($user->isSystemAdmin()) {
            return;
        }

        $now = now();
        $ids = [];

        foreach ($ticket->comments as $comment) {
            if ((int) $comment->user_id === (int) $user->id) {
                continue;
            }

            $this->reads->markCommentSeen($comment, $user);

            if ($comment->seen_at === null) {
                $ids[] = $comment->id;
            }
        }

        if ($ids !== []) {
            TicketComment::whereIn('id', $ids)->update(['seen_at' => $now]);
            // refresh() reloads top-level relations without their nested users,
            // stripping discussion authors (and other nested ticket details).
            // Update only the timestamps we wrote, preserving hydrated users.
            foreach ($ticket->comments->whereIn('id', $ids) as $comment) {
                $comment->seen_at = $now;
                $comment->syncOriginalAttribute('seen_at');
            }
        }
    }

    /**
     * Count tickets the user has not yet seen on the Tickets page.
     * Only office_admin and service_staff get a meaningful count; other
     * roles always return 0 (clients see only their own tickets).
     */
    public function newTicketCount(User $user): int
    {
        $since = $user->tickets_last_viewed_at;

        $query = Ticket::query();

        if ($user->hasPermissionTo('tickets.assign')) {
            $query->whereIn('current_office_id', $user->offices()->pluck('offices.id'));
        } elseif ($user->hasPermissionTo('tickets.resolve')) {
            $query->whereHas('assignment', fn (Builder $a) => $a->where('staff_id', $user->id));
        } else {
            return 0;
        }

        if ($since !== null) {
            $query->where('created_at', '>', $since);
        }

        return $query->count();
    }

    public function markTicketsViewed(User $user): void
    {
        $user->forceFill(['tickets_last_viewed_at' => now()])->save();
    }

    public function openTicket(User $actor, string $ticketId, ?string $note = null): Ticket
    {
        return DB::transaction(function () use ($actor, $ticketId, $note): Ticket {
            $ticket = $this->lockProcessableTicket($actor, $ticketId);

            $this->officeSchedule->ensureTicketOfficeIsOpen($ticket, $actor);

            if ($ticket->status !== 'submitted') {
                throw new ConflictHttpException('Only submitted tickets can be opened.');
            }

            $previousStatus = $ticket->status;
            $ticket->update([
                'status' => 'open',
            ]);

            $this->recordActivity($ticket, $actor, 'ticket.opened', [
                'old_status' => $previousStatus,
                'new_status' => 'open',
            ]);

            if (! $ticket->artaMetric()->exists()) {
                $ticket->load('service');
                $startDate = now();
                $service = $ticket->service;

                $dates = $this->artaCalculator->calculate($service->office_id, $startDate, $service->arta_classification);
                $ticket->artaMetric()->create([
                    'start_date' => $startDate,
                    'due_date' => $dates->due_date,
                    'remaining_time' => $this->artaCalculator->getRemainingWorkingHours($service->office_id, $startDate, $dates->due_date),
                    'breached' => false,
                    'arta_classification' => $service->arta_classification,
                ]);
            }

            return $this->loadTicket($ticket->refresh());
        });
    }

    public function acceptTicket(User $actor, string $ticketId): Ticket
    {
        return DB::transaction(function () use ($actor, $ticketId): Ticket {
            $ticket = $this->lockProcessableTicket($actor, $ticketId);

            $this->officeSchedule->ensureTicketOfficeIsOpen($ticket, $actor);

            if (! in_array($ticket->status, ['submitted', 'open'], true)) {
                throw new ConflictHttpException('Only open or submitted tickets can be accepted.');
            }

            $assignment = $ticket->assignment()->first();
            if (! $assignment || (int) $assignment->staff_id !== $actor->id) {
                throw new ConflictHttpException('You can only accept tickets assigned to you.');
            }

            $previousStatus = $ticket->status;
            $ticket->update([
                'status' => 'in_progress',
            ]);

            $this->recordActivity($ticket, $actor, 'ticket.accepted', [
                'old_status' => $previousStatus,
                'new_status' => 'in_progress',
            ]);

            return $this->loadTicket($ticket->refresh());
        });
    }


    public function resolve(User $actor, string $ticketId, string $resolutionNote): Ticket
    {
        return DB::transaction(function () use ($actor, $ticketId, $resolutionNote): Ticket {
            $ticket = $this->lockProcessableTicket($actor, $ticketId);

            $this->officeSchedule->ensureTicketOfficeIsOpen($ticket, $actor);

            if (! in_array($ticket->status, ['in_progress'], true)) {
                throw new ConflictHttpException('Ticket cannot be resolved from its current status.');
            }

            $previousStatus = $ticket->status;
            $ticket->update([
                'status' => 'waiting_for_evaluation',
                'resolved_at' => now(),
                'resolution_note' => $resolutionNote,
            ]);

            $this->recordActivity($ticket, $actor, 'ticket.resolved', [
                'old_status' => $previousStatus,
                'new_status' => 'waiting_for_evaluation',
            ]);

            dispatch(new \App\Jobs\RecalculateOfficeScoreJob($ticket->current_office_id))->afterCommit();

            return $this->loadTicket($ticket->refresh());
        });
    }

    public function cancel(User $actor, string $ticketId, string $reason, bool $atClientRequest = false): Ticket
    {
        return DB::transaction(function () use ($actor, $ticketId, $reason, $atClientRequest): Ticket {
            $ticket = $this->visibleTicketsQuery($actor)
                ->lockForUpdate()
                ->findOrFail($ticketId);

            if (in_array($ticket->status, ['closed', 'cancelled_by_client', 'cancelled_by_office'], true)) {
                throw new ConflictHttpException('Ticket is already closed or cancelled.');
            }

            $previousStatus = $ticket->status;
            $isStaff = $actor->hasPermissionTo('tickets.open') || $actor->hasPermissionTo('tickets.resolve');
            $newStatus = $isStaff ? 'cancelled_by_office' : 'cancelled_by_client';

            if ($isStaff) {
                $this->ensureCanProcessTicket($actor, $ticket);
            }

            $ticket->artaMetric()->delete();
            $ticket->update([
                'status' => $newStatus,
                'cancellation_reason' => $reason,
                'closed_at' => now(),
                'cancelled_by_user_id' => $actor->id,
                'cancelled_at_client_request' => $isStaff && $atClientRequest,
            ]);

            if ($isStaff) {
                OfficeFlag::create([
                    'office_id' => $ticket->current_office_id,
                    'ticket_id' => $ticket->id,
                    'cancelled_by' => $actor->id,
                    'reason' => $reason,
                    'cancelled_at_client_request' => $atClientRequest,
                ]);

                $ticket->office()->increment('flag_count');
            }

            $this->recordActivity($ticket, $actor, 'ticket.cancelled', [
                'old_status' => $previousStatus,
                'new_status' => $newStatus,
                'reason' => $reason,
                'at_client_request' => $isStaff && $atClientRequest,
            ]);

            event(new \App\Events\TicketCancelled($ticket, $actor, $isStaff && $atClientRequest));

            return $this->loadTicket($ticket->refresh());
        });
    }


    public function transfer(User $actor, string $ticketId, string $toOfficeId, string $reason): Ticket
    {
        return DB::transaction(function () use ($actor, $ticketId, $toOfficeId, $reason): Ticket {
            $ticket = $this->lockProcessableTicket($actor, $ticketId);

            $this->officeSchedule->ensureTicketOfficeIsOpen($ticket, $actor);

            if (in_array($ticket->status, ['resolved', 'waiting_for_evaluation', 'closed', 'cancelled_by_client', 'cancelled_by_office'], true)) {
                throw new ConflictHttpException('Ticket cannot be transferred from its current status.');
            }

            if ((int) $ticket->current_office_id === (int) $toOfficeId) {
                throw ValidationException::withMessages([
                    'to_office_id' => 'Select a different destination office.',
                ]);
            }

            $destination = Office::query()
                ->whereKey($toOfficeId)
                ->where('active', true)
                ->firstOrFail();

            $previousStatus = $ticket->status;
            $fromOfficeId = (int) $ticket->current_office_id;

            $ticket->transfers()->create([
                'origin_service_id' => $ticket->service_id,
                'origin_office_id' => $fromOfficeId,
                'destination_service_id' => $ticket->service_id,
                'destination_office_id' => $destination->id,
                'transfer_reason' => $reason,
                'transferred_by' => $actor->id,
                'transferred_at' => now(),
            ]);

            $ticket->assignment()->delete();
            $ticket->update([
                'current_office_id' => $destination->id,
                'transfer_count' => $ticket->transfer_count + 1,
                'status' => 'submitted',
            ]);

            $this->recordActivity($ticket, $actor, 'ticket.transferred', [
                'old_status' => $previousStatus,
                'new_status' => 'submitted',
                'origin_office_id' => $fromOfficeId,
                'destination_office_id' => $destination->id,
                'reason' => $reason,
            ]);

            return $this->loadTicket($ticket->refresh());
        });
    }

    public function addComment(User $actor, string $ticketId, string $body): Ticket
    {
        return DB::transaction(function () use ($actor, $ticketId, $body): Ticket {
            $ticket = $this->visibleTicketsQuery($actor)
                ->lockForUpdate()
                ->findOrFail($ticketId);

            if (! $actor->isSystemAdmin()
                && in_array($ticket->status, ['closed', 'cancelled_by_client', 'cancelled_by_office'], true)) {
                throw new ConflictHttpException('Ticket discussion is closed.');
            }

            $isAssignedStaff = (int) ($ticket->assignment?->staff_id) === (int) $actor->id;

            if (! $actor->hasPermissionTo('tickets.assign')
                && $actor->offices()->whereKey($ticket->current_office_id)->exists()) {
                if ($isAssignedStaff) {
                    if (in_array($ticket->status, ['submitted', 'open'], true)) {
                        throw new ConflictHttpException('You cannot comment on this ticket until you have accepted it.');
                    }
                } else {
                    throw new ConflictHttpException('You cannot comment on this ticket until it is opened and assigned to you.');
                }
            }

            $ticket->comments()->create([
                'user_id' => $actor->id,
                'body' => $body,
            ]);

            $freshTicket = $this->loadTicket($ticket->refresh());
            event(new TicketUpdated($freshTicket));

            $this->notifyNewMessage($freshTicket, $actor);

            return $freshTicket;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function addAttachments(User $actor, string $ticketId, array $files): Ticket
    {
        return DB::transaction(function () use ($actor, $ticketId, $files): Ticket {
            $ticket = $this->visibleTicketsQuery($actor)
                ->lockForUpdate()
                ->findOrFail($ticketId);

            if (! $actor->isSystemAdmin()
                && in_array($ticket->status, ['closed', 'cancelled_by_client', 'cancelled_by_office'], true)) {
                throw new ConflictHttpException('Ticket attachments are closed.');
            }

            $isAssignedStaff = (int) ($ticket->assignment?->staff_id) === (int) $actor->id;

            if (! $actor->hasPermissionTo('tickets.assign')
                && $actor->offices()->whereKey($ticket->current_office_id)->exists()) {
                if ($isAssignedStaff) {
                    if (in_array($ticket->status, ['submitted', 'open'], true)) {
                        throw new ConflictHttpException('You cannot add attachments to this ticket until you have accepted it.');
                    }
                } else {
                    throw new ConflictHttpException('You cannot add attachments to this ticket until it is opened and assigned to you.');
                }
            }

            foreach ($files as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                $filename = (string) Str::uuid().($extension ? ".{$extension}" : '');
                $path = "ticket-attachments/{$ticket->id}";
                $storedPath = Storage::disk(config('filesystems.default'))->putFileAs($path, $file, $filename);

                if (! $storedPath) {
                    Log::warning('TicketService: attachment upload returned empty', [
                        'ticket_id' => $ticket->id,
                        'filename' => $file->getClientOriginalName(),
                        'disk' => config('filesystems.default'),
                    ]);
                    throw ValidationException::withMessages([
                        'files' => 'Attachment upload failed. The storage service may be unavailable. Please try again in a moment.',
                    ]);
                }

                $ticket->attachments()->create([
                    'user_id' => $actor->id,
                    'filename' => $filename,
                    'original_name' => \App\Http\Middleware\InputSanitization::sanitizeFilename($file->getClientOriginalName()),
                    'mime_type' => (string) $file->getMimeType(),
                    'size_bytes' => (int) $file->getSize(),
                    'path' => $storedPath,
                ]);
            }

            $freshTicket = $this->loadTicket($ticket->refresh());
            event(new TicketUpdated($freshTicket));

            return $freshTicket;
        });
    }

    public function checkClientCanCreateTicket(User $client): array
    {
        $hasActiveTicket = Ticket::query()
            ->where('client_id', $client->id)
            ->whereIn('status', self::OPEN_STATUSES)
            ->exists();

        if ($hasActiveTicket) {
            return [
                'allowed' => false,
                'reason' => 'You already have an active ticket. Please wait until it is completed and submit the required evaluation before creating a new ticket.',
            ];
        }

        return ['allowed' => true];
    }

    public function deleteTicket(Ticket $ticket): void
    {
        DB::transaction(function () use ($ticket): void {
            $ticketId = $ticket->id;

            $ticket->artaMetric()->delete();
            $ticket->assignment()->delete();
            $ticket->comments()->delete();
            $ticket->transfers()->delete();
            $ticket->activities()->delete();

            foreach ($ticket->attachments as $attachment) {
                Storage::disk(config('filesystems.default'))->delete($attachment->path);
            }
            $ticket->attachments()->delete();

            $ticket->evaluation?->responses()?->delete();
            $ticket->evaluation()?->delete();

            $ticket->delete();

            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => request()->user()->id,
                'action' => 'ticket.deleted',
                'module' => 'Tickets',
                'description' => 'Deleted ticket',
                'entity_type' => 'Ticket',
                'entity_id' => $ticketId,
                'ip_address' => request()->ip(),
                'payload' => ['ticket_id' => $ticketId],
                'created_at' => now(),
            ]);
        });
    }

    private function ensureClientCanCreateTicket(User $client): void
    {
        $check = $this->checkClientCanCreateTicket($client);
        
        if (! $check['allowed']) {
            $key = str_contains($check['reason'], 'evaluation') ? 'evaluation' : 'ticket';
            throw ValidationException::withMessages([
                $key => $check['reason'],
            ]);
        }
    }

    private function visibleTicketsQuery(User $user): Builder
    {
        $query = Ticket::query();

        if ($user->isSystemAdmin()) {
            return $query;
        }

        if ($user->hasPermissionTo('tickets.assign')) {
            return $query->where(function (Builder $q) use ($user) {
                $q->where('client_id', $user->id)
                  ->orWhereIn('current_office_id', $user->offices()->pluck('offices.id'));
            });
        }

        if ($user->hasPermissionTo('tickets.resolve')) {
            return $query->where(function (Builder $q) use ($user) {
                $q->where('client_id', $user->id)
                  ->orWhereHas('assignment', fn (Builder $a) => $a->where('staff_id', $user->id));
            });
        }

        return $query->where('client_id', $user->id);
    }

    private function lockProcessableTicket(User $actor, string $ticketId): Ticket
    {
        $ticket = $this->visibleTicketsQuery($actor)
            ->with('assignment')
            ->lockForUpdate()
            ->findOrFail($ticketId);

        $this->ensureCanProcessTicket($actor, $ticket);

        return $ticket;
    }

    private function ensureCanProcessTicket(User $actor, Ticket $ticket): void
    {
        if ($actor->isSystemAdmin()) {
            return;
        }

        if (($actor->hasPermissionTo('tickets.open') || $actor->hasPermissionTo('tickets.resolve'))
            && $actor->offices()->whereKey($ticket->current_office_id)->exists()) {
            return;
        }

        throw new AuthorizationException('You are not allowed to process this ticket.');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $statuses
     */
    private function applyFilters(Builder $query, array $filters, array $statuses): void
    {
        $expandedStatuses = collect($statuses)
            ->flatMap(fn (string $status) => $status === 'open' ? self::OPEN_STATUSES : [$status])
            ->unique()
            ->values()
            ->all();

        if ($expandedStatuses !== []) {
            $query->whereIn('status', $expandedStatuses);
        }

        if (! empty($filters['office_id'])) {
            $query->where('current_office_id', $filters['office_id']);
        }

        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            // Escape LIKE wildcards to prevent pattern injection
            $search = addcslashes($search, '%_\\');

            $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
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
            'evaluation',
        ]);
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
            'description' => $this->describeTicketAction($action, $payload),
            'entity_type' => 'Ticket',
            'entity_id' => $ticket->id,
            'ip_address' => request()->ip(),
            'payload' => $payload,
            'created_at' => now(),
        ]);

        $this->notifyTicketParticipants($ticket, $actor, $action, $payload);

        $freshTicket = $this->loadTicket($ticket->refresh());
        event(new TicketUpdated($freshTicket));

        if (array_key_exists('new_status', $payload)) {
            event(new TicketStatusChanged($freshTicket, (string) $payload['new_status']));
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function notifyTicketParticipants(Ticket $ticket, User $actor, string $action, array $payload): void
    {
        $recipientIds = collect();

        // Delivery depends on the destination office, not the submitter's role.
        if ($action === 'ticket.created' || $action === 'ticket.transferred') {
            $recipientIds = User::permission('tickets.assign')
                ->whereIn('status', ['active', 'warning'])
                ->whereHas('offices', fn (Builder $query) => $query->whereKey($ticket->current_office_id))
                ->pluck('id');
        }
        if ($action !== 'ticket.created') {
            $recipientIds->push($ticket->client_id);
            if (! $actor->hasPermissionTo('tickets.open') && ! $actor->hasPermissionTo('tickets.resolve')) {
                $recipientIds = $recipientIds->merge(User::permission('tickets.open')
                    ->whereIn('status', ['active', 'warning'])
                    ->whereHas('offices', fn (Builder $query) => $query->whereKey($ticket->current_office_id))
                    ->pluck('id'));
            }
        }

        $recipientIds
            ->unique()
            ->reject(fn (mixed $userId) => (int) $userId === (int) $actor->id)
            ->each(function (mixed $userId) use ($ticket, $action, $payload): void {
                $notification = Notification::create([
                    'id' => (string) Str::uuid(),
                    'user_id' => (int) $userId,
                    'type' => $action,
                    'data' => [
                        'ticket_id' => $ticket->id,
                        'title' => $ticket->title,
                        'status' => $ticket->status,
                        'action' => $action,
                        'payload' => array_merge($payload, [
                            'service' => $ticket->service?->name ?? 'Unknown Service',
                            'priority' => ucfirst($ticket->service?->priority_level ?? 'Normal'),
                        ]),
                    ],
                ]);

                event(new NotificationSent($notification));
            });
    }

    /**
     * Notify all ticket participants about a new message.
     *
     * Uses upsert: if the recipient already has an unread notification
     * for this ticket, increment message_count and bump created_at
     * instead of creating a duplicate row.
     */
    private function notifyNewMessage(Ticket $ticket, User $actor): void
    {
        $recipientIds = collect();

        // Client always gets notified (unless they sent the message).
        $recipientIds->push($ticket->client_id);

        // Assigned staff member.
        if ($ticket->assignment && (int) $ticket->assignment->staff_id !== (int) $actor->id) {
            $recipientIds->push($ticket->assignment->staff_id);
        }

        // Active staff/admins in the current office who can see the ticket.
        $officeUserIds = User::permission('tickets.open')
            ->where('status', 'active')
            ->whereHas('offices', fn (Builder $query) => $query->whereKey($ticket->current_office_id))
            ->pluck('id');

        $recipientIds = $recipientIds->merge($officeUserIds)->unique()
            ->reject(fn (mixed $userId) => (int) $userId === (int) $actor->id);

        $recipientIds->each(function (mixed $userId) use ($ticket, $actor): void {
            $action = 'ticket.new_message';
            $now = now();

            $existing = Notification::where('user_id', (int) $userId)
                ->where('type', $action)
                ->where('ticket_id', $ticket->id)
                ->whereNull('read_at')
                ->first();

            if ($existing) {
                $existing->update([
                    'message_count' => $existing->message_count + 1,
                    'created_at' => $now,
                    'data' => [
                        'ticket_id' => $ticket->id,
                        'title' => $ticket->title,
                        'status' => $ticket->status,
                        'action' => $action,
                        'sender_name' => $actor->name,
                        'sender_role' => $actor->role,
                        'payload' => [
                            'service' => $ticket->service?->name ?? 'Unknown Service',
                            'priority' => ucfirst($ticket->service?->priority_level ?? 'Normal'),
                        ],
                    ],
                ]);

                event(new NotificationSent($existing->refresh()));
            } else {
                $notification = Notification::create([
                    'id' => (string) Str::uuid(),
                    'user_id' => (int) $userId,
                    'type' => $action,
                    'ticket_id' => $ticket->id,
                    'message_count' => 1,
                    'data' => [
                        'ticket_id' => $ticket->id,
                        'title' => $ticket->title,
                        'status' => $ticket->status,
                        'action' => $action,
                        'sender_name' => $actor->name,
                        'sender_role' => $actor->role,
                        'payload' => [
                            'service' => $ticket->service?->name ?? 'Unknown Service',
                            'priority' => ucfirst($ticket->service?->priority_level ?? 'Normal'),
                        ],
                    ],
                ]);

                event(new NotificationSent($notification));
            }
        });
    }

    private function describeTicketAction(string $action, array $payload): string
    {
        return match ($action) {
            'ticket.status_changed' => 'Changed status to ' . ($payload['new_status'] ?? 'unknown'),
            'ticket.opened' => 'Opened ticket',
            'ticket.claimed' => 'Claimed ticket',
            'ticket.resolved' => 'Resolved ticket',
            'ticket.cancelled' => 'Cancelled ticket',
            'ticket.reopened' => 'Reopened ticket',
            'ticket.waiting_for_evaluation' => 'Marked as pending evaluation',
            'ticket.evaluation_submitted' => 'Evaluation submitted',
            default => 'Updated ticket',
        };
    }
}
