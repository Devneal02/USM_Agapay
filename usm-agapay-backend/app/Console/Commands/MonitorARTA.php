<?php

namespace App\Console\Commands;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Domain\ARTA\Services\ARTADateCalculator;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Domain\Ticket\Models\Ticket;
use App\Events\NotificationSent;
use App\Events\TicketUpdated;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class MonitorARTA extends Command
{
    protected $signature = 'arta:check';

    protected $description = 'Update ARTA remaining time and create warning/breach events for open tickets.';

    public function __construct(
        private readonly ARTADateCalculator $artaCalculator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = CarbonImmutable::now();
        $processed = 0;
        $warned = 0;
        $breached = 0;

        ARTAMetric::query()
            ->with('ticket.service')
            ->whereHas('ticket', fn (Builder $query) => $query->whereIn('status', [
                'open',
                'in_progress',
            ]))
            ->chunkById(100, function ($metrics) use ($now, &$processed, &$warned, &$breached): void {
                foreach ($metrics as $metric) {
                    $ticket = $metric->ticket;

                    if (! $ticket?->service) {
                        continue;
                    }

                    $targetHours = $this->artaCalculator->targetWorkingHours($ticket->service->arta_classification);

                    $remainingHours = $this->artaCalculator->getRemainingWorkingHours(
                        $ticket->office_id,
                        $now,
                        CarbonImmutable::instance($metric->due_date),
                    );
                    $elapsedHours = max($targetHours - $remainingHours, 0);
                    $elapsedRatio = $targetHours === 0 ? 1 : $elapsedHours / $targetHours;
                    $isBreached = $now->greaterThanOrEqualTo(CarbonImmutable::instance($metric->due_date));

                    $updates = [
                        'remaining_time' => $remainingHours,
                    ];

                    if ($elapsedRatio >= 0.8 && ! $metric->warned_at && ! $metric->breached) {
                        $updates['warned_at'] = now();
                        $warned++;
                        $this->recordEvent($ticket, 'arta.warning', [
                            'due_date' => $metric->due_date?->toDateString(),
                            'remaining_hours' => $remainingHours,
                        ]);
                    }

                    if ($isBreached && ! $metric->breached) {
                        $updates['breached'] = true;
                        $breached++;
                        $this->recordEvent($ticket, 'arta.breached', [
                            'due_date' => $metric->due_date?->toDateString(),
                            'remaining_hours' => $remainingHours,
                        ]);
                    }

                    $metric->update($updates);
                    $processed++;
                }
            });

        $this->info("Processed {$processed} ARTA metrics. Warnings: {$warned}. Breaches: {$breached}.");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function recordEvent(Ticket $ticket, string $action, array $payload): void
    {
        $ticket->activities()->create([
            'actor_id' => null,
            'action' => $action,
            'payload' => $payload,
        ]);

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => null,
            'action' => $action,
            'module' => 'ARTA Compliance',
            'description' => match ($action) {
                'ticket.arta_warning' => 'ARTA deadline warning triggered',
                'ticket.arta_breached' => 'ARTA deadline breached',
                default => 'ARTA compliance event',
            },
            'entity_type' => 'Ticket',
            'entity_id' => $ticket->id,
            'payload' => $payload,
            'created_at' => now(),
        ]);

        $recipientIds = User::query()
            ->where('status', 'active')
            ->whereIn('role', ['service_staff', 'office_admin'])
            ->whereHas('offices', fn (Builder $query) => $query->whereKey($ticket->current_office_id))
            ->pluck('id')
            ->push($ticket->client_id)
            ->unique();

        foreach ($recipientIds as $userId) {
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
        }

        event(new TicketUpdated($ticket->load(['service', 'currentOffice'])));
    }
}
