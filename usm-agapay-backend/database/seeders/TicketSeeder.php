<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * TicketSeeder
 *
 * Seeds a realistic spread of tickets, assignments, ARTA metrics, evaluations,
 * transfers, activities, and audit entries across both offices and the past six
 * months, so the performance reports (staff / office / university) render
 * meaningful data instead of empty charts.
 *
 * Designed to run after RolePermissionSeeder, OfficeSeeder, UserSeeder,
 * ServiceSeeder, and EvaluationTemplateSeeder. Idempotent-ish: it appends demo
 * tickets on every seed; use `migrate:fresh --seed` for a clean dataset.
 */
class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $start = $now->copy()->subMonths(6);

        // ── Reference data ──────────────────────────────────────────────
        $officeIds = DB::table('offices')->pluck('id', 'code')->toArray();
        $officeCodes = array_keys($officeIds);

        $accounts = DB::table('users')
            ->whereIn('email', [
                'client1@email.test',
                'client2@email.test',
                'aro.staff@email.test',
                'icto.staff@email.test',
                'aro.admin@email.test',
                'icto.admin@email.test',
            ])
            ->get()
            ->keyBy('email');

        $clients = [
            $accounts['client1@email.test']->id,
            $accounts['client2@email.test']->id,
        ];

        $staffByOffice = [
            'ARO' => $accounts['aro.staff@email.test']->id,
            'ICTO' => $accounts['icto.staff@email.test']->id,
        ];
        $adminByOffice = [
            'ARO' => $accounts['aro.admin@email.test']->id,
            'ICTO' => $accounts['icto.admin@email.test']->id,
        ];

        $servicesByOffice = DB::table('services')
            ->whereIn('office_id', array_values($officeIds))
            ->get()
            ->groupBy('office_id');

        $template = EvaluationTemplate::query()
            ->with('questions')
            ->where('name', 'Default Service Evaluation')
            ->first();
        $questions = $template?->questions->all() ?? [];

        $workingDaysByClassification = [
            'simple' => 3,
            'complex' => 10,
            'highly_technical' => 20,
        ];

        // ── Dataset shape (per office) ─────────────────────────────────
        $statusPlan = [
            'closed' => 35,                  // resolved + evaluated
            'waiting_for_evaluation' => 6,   // resolved, awaiting evaluation
            'resolved' => 5,
            'in_progress' => 12,
            'open' => 8,
            'submitted' => 5,
            'cancelled_by_client' => 6,
            'cancelled_by_office' => 4,
            'transferred' => 4,
        ];
        $recentStatuses = ['open', 'in_progress', 'submitted', 'waiting_for_evaluation', 'transferred'];
        $resolvedStatuses = ['resolved', 'waiting_for_evaluation', 'closed'];
        $cancelledStatuses = ['cancelled_by_client', 'cancelled_by_office'];
        $breachableStatuses = ['open', 'in_progress', 'submitted', 'waiting_for_evaluation', 'transferred'];

        $tickets = [];
        $assignments = [];
        $artaMetrics = [];
        $evaluations = [];
        $activities = [];
        $transfers = [];
        $auditLogs = [];

        foreach ($officeCodes as $officeCode) {
            $officeId = $officeIds[$officeCode];
            $services = $servicesByOffice->get($officeId)?->all() ?? [];

            if (empty($services)) {
                continue;
            }

            $staffId = $staffByOffice[$officeCode];
            $adminId = $adminByOffice[$officeCode];
            $destinationCode = $officeCode === 'ARO' ? 'ICTO' : 'ARO';

            foreach ($statusPlan as $status => $count) {
                for ($i = 0; $i < $count; $i++) {
                    $created = in_array($status, $recentStatuses, true)
                        ? $this->randomDateBetween($now->copy()->subDays(28), $now->copy()->subMinutes(90))
                        : $this->randomDateBetween($start, $now->copy()->subDays(3));

                    $service = $services[array_rand($services)];
                    $clientId = $clients[array_rand($clients)];
                    $isTransferred = $status === 'transferred';
                    $currentOfficeId = $isTransferred ? $officeIds[$destinationCode] : $officeId;

                    $resolvedAt = null;
                    $closedAt = null;

                    if (in_array($status, $resolvedStatuses, true)) {
                        $resolvedAt = $created->copy()->addHours(random_int(24, 168))->min($now);
                    }

                    if ($status === 'closed') {
                        $closedAt = $resolvedAt->copy()->addHours(random_int(12, 48))->min($now);
                    } elseif (in_array($status, $cancelledStatuses, true)) {
                        $closedAt = $created->copy()->addHours(random_int(12, 120))->min($now);
                    }

                    $assignedAt = $status === 'submitted'
                        ? null
                        : $created->copy()->addHours(random_int(2, 30))->min($now);

                    $lastActivityAt = $closedAt ?? $resolvedAt ?? $assignedAt ?? $created;
                    $ticketId = (string) Str::ulid();

                    $tickets[] = [
                        'id' => $ticketId,
                        'client_id' => $clientId,
                        'office_id' => $officeId,
                        'service_id' => $service->id,
                        'origin_office_id' => $officeId,
                        'current_office_id' => $currentOfficeId,
                        'title' => $this->ticketTitle($service->name),
                        'description' => $this->ticketDescription($service->name),
                        'status' => $status,
                        'transfer_count' => $isTransferred ? 1 : 0,
                        'resolved_at' => $resolvedAt,
                        'closed_at' => $closedAt,
                        'cancellation_reason' => in_array($status, $cancelledStatuses, true)
                            ? $this->cancellationReason($status)
                            : null,
                        'cancelled_by_user_id' => in_array($status, $cancelledStatuses, true)
                            ? ($status === 'cancelled_by_office' ? $staffId : $clientId)
                            : null,
                        'cancelled_at_client_request' => $status === 'cancelled_by_client'
                            || ($status === 'cancelled_by_office' && random_int(0, 3) === 0),
                        'resolution_note' => $resolvedAt ? $this->resolutionNote() : null,
                        'created_at' => $created,
                        'updated_at' => $lastActivityAt,
                    ];

                    // ARTA metric — cancelled tickets drop theirs, mirroring the service.
                    if (! in_array($status, $cancelledStatuses, true)) {
                        $due = $created->copy()->addDays($workingDaysByClassification[$service->arta_classification]);
                        $breached = in_array($status, $breachableStatuses, true) && $due->lt($now);

                        $artaMetrics[] = [
                            'ticket_id' => $ticketId,
                            'start_date' => $created->toDateString(),
                            'due_date' => $due->toDateString(),
                            'remaining_time' => $breached ? 0 : random_int(8, 80),
                            'breached' => $breached,
                            'warned_at' => $breached ? $due->copy()->subDay() : null,
                        ];
                    }

                    // Assignment — submitted tickets are not yet assigned.
                    if ($status !== 'submitted') {
                        $assignments[] = [
                            'ticket_id' => $ticketId,
                            'staff_id' => $isTransferred ? $staffByOffice[$destinationCode] : $staffId,
                            'assigned_by' => $isTransferred ? $adminByOffice[$destinationCode] : $adminId,
                            'assigned_at' => $assignedAt,
                            'reassigned_at' => null,
                        ];
                    }

                    // Transfer record for transferred tickets.
                    if ($isTransferred) {
                        $transfers[] = [
                            'ticket_id' => $ticketId,
                            'origin_service_id' => $service->id,
                            'origin_office_id' => $officeId,
                            'destination_service_id' => $service->id,
                            'destination_office_id' => $currentOfficeId,
                            'transfer_reason' => $this->transferReason(),
                            'transferred_by' => $adminId,
                            'transferred_at' => $created->copy()->addHours(random_int(24, 72))->min($now),
                        ];
                    }

                    // Evaluation + responses for closed tickets (inserted after
                    // tickets exist, so the ticket_id FK is satisfied).
                    if ($status === 'closed' && $template) {
                        $evaluations[] = [
                            'ticket_id' => $ticketId,
                            'client_id' => $clientId,
                            'template_id' => $template->id,
                            'submitted_at' => $closedAt,
                            'answers' => array_map(
                                fn ($question) => [
                                    'question_id' => $question->id,
                                    'answer' => $this->answerFor($question->question_type),
                                ],
                                $questions,
                            ),
                        ];
                    }

                    // Lifecycle activities.
                    foreach ($this->lifecycle($status, $clientId, $staffId, $created, $assignedAt, $resolvedAt, $closedAt, $isTransferred) as $step) {
                        $activities[] = [
                            'ticket_id' => $ticketId,
                            'actor_id' => $step['actor'],
                            'action' => $step['action'],
                            'payload' => json_encode($step['payload']),
                            'created_at' => $step['at'],
                            'updated_at' => $step['at'],
                        ];
                    }

                    // Audit entries (populates system_usage on the university report).
                    $auditLogs[] = [
                        'id' => (string) Str::uuid(),
                        'actor_id' => $clientId,
                        'action' => 'ticket.created',
                        'module' => 'Tickets',
                        'description' => 'Created ticket',
                        'entity_type' => 'Ticket',
                        'entity_id' => $ticketId,
                        'payload' => json_encode(['status' => 'submitted', 'office_id' => $officeId]),
                        'created_at' => $created,
                    ];

                    if ($status !== 'submitted') {
                        $auditLogs[] = [
                            'id' => (string) Str::uuid(),
                            'actor_id' => $staffId,
                            'action' => $this->terminalAuditAction($status),
                            'module' => 'Tickets',
                            'description' => $this->terminalAuditDescription($status),
                            'entity_type' => 'Ticket',
                            'entity_id' => $ticketId,
                            'payload' => json_encode(['status' => $status]),
                            'created_at' => $lastActivityAt,
                        ];
                    }
                }
            }
        }

        // ── Persist (FK-safe order) ────────────────────────────────────
        $this->insertChunked('tickets', $tickets);
        $this->insertChunked('ticket_assignments', $assignments);
        $this->insertChunked('arta_metrics', $artaMetrics);
        $this->insertChunked('ticket_transfers', $transfers);

        // Evaluations must reference tickets, which are now inserted.
        $evaluationResponses = [];
        foreach ($evaluations as $evaluation) {
            $evaluationId = DB::table('ticket_evaluations')->insertGetId([
                'ticket_id' => $evaluation['ticket_id'],
                'client_id' => $evaluation['client_id'],
                'template_id' => $evaluation['template_id'],
                'submitted_at' => $evaluation['submitted_at'],
            ]);

            foreach ($evaluation['answers'] as $answer) {
                $evaluationResponses[] = [
                    'ticket_evaluation_id' => $evaluationId,
                    'question_id' => $answer['question_id'],
                    'answer_value' => $answer['answer'],
                ];
            }
        }

        $this->insertChunked('evaluation_responses', $evaluationResponses);
        $this->insertChunked('ticket_activities', $activities);
        $this->insertChunked('audit_logs', $auditLogs);

        // ── Flag statuses for offices and staff (idempotent) ────────────
        foreach ($officeCodes as $officeCode) {
            DB::table('flag_statuses')->updateOrInsert(
                ['flaggable_type' => Office::class, 'flaggable_id' => $officeIds[$officeCode]],
                [
                    'cancellation_rate' => 11.76,
                    'is_flagged' => false,
                    'window_days' => 30,
                    'calculated_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
        foreach ($staffByOffice as $staffId) {
            DB::table('flag_statuses')->updateOrInsert(
                ['flaggable_type' => User::class, 'flaggable_id' => $staffId],
                [
                    'cancellation_rate' => 0.00,
                    'is_flagged' => false,
                    'window_days' => 30,
                    'calculated_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $this->command?->info(sprintf(
            'TicketSeeder: seeded %d tickets, %d assignments, %d ARTA metrics, %d transfers, and %d audit entries.',
            count($tickets),
            count($assignments),
            count($artaMetrics),
            count($transfers),
            count($auditLogs),
        ));
    }

    /**
     * SQL Server caps parameterized inserts at 2100 bindings, so large
     * batches must be split into smaller chunks.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function insertChunked(string $table, array $rows, int $perChunk = 100): void
    {
        foreach (array_chunk($rows, $perChunk) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function randomDateBetween(Carbon $from, Carbon $to): Carbon
    {
        $diffDays = (int) floor($from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()));
        $offset = $diffDays > 0 ? random_int(0, $diffDays) : 0;
        $date = $from->copy()->startOfDay()->addDays($offset);
        $date->setTime(random_int(0, 8), random_int(0, 59), random_int(0, 59));

        return $date->lt($to) ? $date : $to->copy()->subMinutes(random_int(10, 120));
    }

    /**
     * @return array<int, array{action: string, actor: int, at: Carbon, payload: array<string, mixed>}>
     */
    private function lifecycle(
        string $status,
        int $clientId,
        int $staffId,
        Carbon $created,
        ?Carbon $assignedAt,
        ?Carbon $resolvedAt,
        ?Carbon $closedAt,
        bool $isTransferred,
    ): array {
        $steps = [
            ['action' => 'ticket.created', 'actor' => $clientId, 'at' => $created, 'payload' => ['status' => 'submitted']],
        ];

        $add = function (string $action, int $actor, ?Carbon $at, array $payload = []) use (&$steps): void {
            if ($at) {
                $steps[] = ['action' => $action, 'actor' => $actor, 'at' => $at, 'payload' => $payload];
            }
        };

        if ($status !== 'submitted') {
            $add('ticket.opened', $staffId, $assignedAt, ['new_status' => 'open']);
        }

        if (in_array($status, ['in_progress', 'resolved', 'waiting_for_evaluation', 'closed'], true)) {
            $add('ticket.accepted', $staffId, $assignedAt?->copy()->addHours(random_int(1, 6)), ['new_status' => 'in_progress']);
        }

        if (in_array($status, ['resolved', 'waiting_for_evaluation', 'closed'], true)) {
            $add('ticket.resolved', $staffId, $resolvedAt, ['new_status' => 'waiting_for_evaluation']);
        }

        if ($status === 'closed') {
            $add('ticket.evaluation_submitted', $clientId, $closedAt, ['new_status' => 'closed']);
        }

        if ($isTransferred) {
            $add('ticket.transferred', $staffId, $assignedAt?->copy()->addHours(random_int(24, 72)), ['new_status' => 'submitted']);
        }

        if ($status === 'cancelled_by_client') {
            $add('ticket.cancelled', $clientId, $closedAt, ['new_status' => 'cancelled_by_client']);
        }

        if ($status === 'cancelled_by_office') {
            $add('ticket.cancelled', $staffId, $closedAt, ['new_status' => 'cancelled_by_office']);
        }

        return $steps;
    }

    private function terminalAuditAction(string $status): string
    {
        return match ($status) {
            'closed' => 'ticket.evaluation_submitted',
            'resolved', 'waiting_for_evaluation' => 'ticket.resolved',
            'in_progress' => 'ticket.accepted',
            'open' => 'ticket.opened',
            'cancelled_by_client', 'cancelled_by_office' => 'ticket.cancelled',
            'transferred' => 'ticket.transferred',
            default => 'ticket.status_changed',
        };
    }

    private function terminalAuditDescription(string $status): string
    {
        return match ($status) {
            'closed' => 'Submitted evaluation for ticket',
            'resolved', 'waiting_for_evaluation' => 'Resolved ticket',
            'in_progress' => 'Accepted ticket',
            'open' => 'Opened ticket',
            'cancelled_by_client', 'cancelled_by_office' => 'Cancelled ticket',
            'transferred' => 'Transferred ticket',
            default => 'Updated ticket',
        };
    }

    private function ticketTitle(string $serviceName): string
    {
        $prefixes = ['Request:', 'Inquiry:', 'Follow-up on', 'New'];
        return sprintf('%s %s', $prefixes[array_rand($prefixes)], $serviceName);
    }

    private function ticketDescription(string $serviceName): string
    {
        $intents = [
            "I would like to request assistance with {$serviceName}.",
            "Please process my request for {$serviceName} at your earliest convenience.",
            "I am submitting a request for {$serviceName} and would appreciate a confirmation once received.",
            "Kindly assist me with {$serviceName} as I need this for my official records.",
        ];
        return $intents[array_rand($intents)];
    }

    private function resolutionNote(): string
    {
        $notes = [
            'Request has been processed and the documents were released to the client.',
            'The concern was resolved. The client was notified through their registered contact details.',
            'Processed successfully; official copies have been made available for pickup.',
            'Issue has been addressed and the account has been restored.',
        ];
        return $notes[array_rand($notes)];
    }

    private function cancellationReason(string $status): string
    {
        if ($status === 'cancelled_by_client') {
            $reasons = [
                'I no longer need this request.',
                'I have already received the documents through another channel.',
                'I submitted the request by mistake.',
                'I will resubmit with the correct details at a later time.',
            ];
        } else {
            $reasons = [
                'Incomplete or invalid supporting documents submitted.',
                'The request duplicates an existing active ticket.',
                'Information provided does not match official records.',
                'No response from the client despite repeated follow-ups.',
            ];
        }

        return $reasons[array_rand($reasons)];
    }

    private function transferReason(): string
    {
        $reasons = [
            'The request is better handled by the receiving office.',
            'Escalated to the appropriate office for further processing.',
            'Service ownership was corrected after intake.',
        ];
        return $reasons[array_rand($reasons)];
    }

    private function answerFor(string $questionType): string
    {
        return match ($questionType) {
            'five_star' => (string) random_int(3, 5),
            'yes_no' => random_int(0, 4) === 0 ? 'no' : 'yes',
            'likert' => ['Very Slow', 'Slow', 'Neutral', 'Fast', 'Very Fast'][random_int(2, 4)],
            default => random_int(0, 3) === 0 ? 'No additional comments.' : '',
        };
    }
}