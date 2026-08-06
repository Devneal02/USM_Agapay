<?php

namespace Database\Seeders;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationQuestion;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketSeeder extends Seeder
{
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const PREFIXES = [
        'Request for',
        'Follow-up on',
        'Status update:',
        'Application for',
        'Inquiry about',
        'Submission for',
    ];

    private const BODIES = [
        'I would like to request assistance regarding this concern. Please let me know what documents are needed.',
        'I am following up on my previous request. Kindly process it at your earliest convenience.',
        'Kindly assist me with this request. I have prepared all the necessary requirements.',
        'Please advise on the next steps and the expected processing time for this request.',
        'I am having trouble with this concern and would appreciate immediate assistance.',
    ];

    private const RESOLUTION_NOTES = [
        'Request has been processed and released to the client.',
        'All requirements verified. Document released.',
        'Issue resolved. Client has been notified.',
        'Completed within the ARTA processing time.',
        'Processed successfully. No further action needed.',
    ];

    private const CANCELLATION_REASONS = [
        'Client no longer needs the request.',
        'Duplicate request, already processed under another ticket.',
        'Client failed to submit the required documents.',
        'Incomplete requirements provided by the client.',
    ];

    private const TRANSFER_REASONS = [
        'Request is outside the scope of this office.',
        'Service is handled by the destination office.',
        'Incorrect initial routing.',
    ];

    private const CLIENT_COMMENTS = [
        'Thank you, please proceed.',
        'How long will this take?',
        'Do you need additional documents from me?',
        'I appreciate the quick response.',
    ];

    private const STAFF_COMMENTS = [
        'We are currently processing your request.',
        'Please provide the additional requirements.',
        'Your request is now being worked on.',
        'We will update you once it is complete.',
    ];

    private int $ticketIndex = 0;

    public function run(): void
    {
        $this->ensureClients();

        $clients = User::where('role', 'client')->where('status', 'active')->orderBy('id')->pluck('id')->all();
        if ($clients === []) {
            return;
        }

        $activeClients = User::where('role', 'client')
            ->where('status', 'active')
            ->whereIn('email', array_map(fn (int $n): string => "client{$n}@email.test", range(3, 8)))
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($activeClients === []) {
            $activeClients = $clients;
        }

        $staffByOffice = User::where('role', 'service_staff')
            ->where('status', 'active')
            ->get()
            ->flatMap(fn (User $user): array => $user->offices->map(
                fn ($office): array => ['office_id' => (int) $office->id, 'staff_id' => (int) $user->id]
            )->all())
            ->groupBy('office_id')
            ->map(fn ($rows): array => $rows->pluck('staff_id')->all())
            ->all();

        $adminByOffice = User::whereIn('role', ['office_admin', 'system_admin'])
            ->where('status', 'active')
            ->get()
            ->flatMap(fn (User $user): array => $user->offices->map(
                fn ($office): array => ['office_id' => (int) $office->id, 'admin_id' => (int) $user->id]
            )->all())
            ->groupBy('office_id')
            ->map(fn ($rows): array => $rows->pluck('admin_id')->all())
            ->all();

        $systemAdminId = User::where('role', 'system_admin')->where('status', 'active')->value('id');

        $offices = Office::where('active', true)->orderBy('id')->get();
        if ($offices->isEmpty()) {
            return;
        }

        $officeIds = $offices->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $services = Service::where('active', true)->get();
        if ($services->isEmpty()) {
            return;
        }

        $templates = $this->ensureEvaluationTemplates($offices);
        $templateIdByOffice = $templates->pluck('id', 'office_id')->map(fn ($id): int => (int) $id)->all();
        $questionIdsByTemplate = EvaluationQuestion::query()
            ->whereIn('template_id', $templates->pluck('id'))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('template_id')
            ->map(fn ($rows): array => $rows->pluck('id')->all())
            ->all();

        mt_srand(20260707);
        $now = Carbon::now();

        $counts = [
            'closed' => 42,
            'in_progress' => 20,
            'open' => 16,
            'submitted' => 16,
            'waiting_for_evaluation' => 14,
            'resolved' => 11,
            'cancelled_by_client' => 8,
            'cancelled_by_office' => 6,
            'transferred' => 4,
        ];

        foreach ($counts as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $this->seedTicket(
                    status: $status,
                    clients: $clients,
                    activeClients: $activeClients,
                    staffByOffice: $staffByOffice,
                    adminByOffice: $adminByOffice,
                    systemAdminId: $systemAdminId ? (int) $systemAdminId : null,
                    officeIds: $officeIds,
                    services: $services,
                    templateIdByOffice: $templateIdByOffice,
                    questionIdsByTemplate: $questionIdsByTemplate,
                    now: $now,
                );
            }
        }
    }

    private function seedTicket(
        string $status,
        array $clients,
        array $activeClients,
        array $staffByOffice,
        array $adminByOffice,
        ?int $systemAdminId,
        array $officeIds,
        Collection $services,
        array $templateIdByOffice,
        array $questionIdsByTemplate,
        Carbon $now,
    ): void {
        $id = $this->deterministicUlid($this->ticketIndex++);

        if (DB::table('tickets')->where('id', $id)->exists()) {
            return;
        }

        $isActive = in_array($status, ['submitted', 'open', 'in_progress', 'waiting_for_evaluation', 'resolved'], true);
        $clientId = $isActive
            ? $activeClients[mt_rand(0, count($activeClients) - 1)]
            : $clients[mt_rand(0, count($clients) - 1)];

        $service = $services[mt_rand(0, $services->count() - 1)];
        $officeId = (int) $service->office_id;

        $createdAt = $now->copy()
            ->subDays(mt_rand(0, 179))
            ->setTime(mt_rand(7, 18), mt_rand(0, 59), mt_rand(0, 59));

        $openedAt = $createdAt->copy()->addMinutes(mt_rand(30, 240));
        $assignedAt = $openedAt->copy()->addMinutes(mt_rand(15, 180));
        $acceptedAt = $assignedAt->copy()->addMinutes(mt_rand(10, 120));
        $resolvedAt = $acceptedAt->copy()->addDays(mt_rand(1, 6))->addHours(mt_rand(2, 6));
        $closedAt = $resolvedAt->copy()->addDays(mt_rand(1, 4));
        $cancelledAt = $createdAt->copy()->addDays(mt_rand(1, 8));
        $transferredAt = $openedAt->copy()->addDays(mt_rand(1, 4));

        $staffId = $this->pickStaff($officeId, $staffByOffice);
        $assignerId = $this->pickAdminForOffice($officeId, $adminByOffice, $systemAdminId);

        $destinationOfficeId = $officeId;
        $transferCount = 0;
        $resolved = null;
        $closed = null;
        $cancelledBy = null;
        $cancelledAtClientRequest = false;
        $cancellationReason = null;
        $resolutionNote = null;
        $previousStatusForCancel = 'submitted';

        switch ($status) {
            case 'closed':
            case 'resolved':
            case 'waiting_for_evaluation':
                $resolved = $resolvedAt;
                $resolutionNote = $this->pick(self::RESOLUTION_NOTES);
                break;

            case 'cancelled_by_client':
                $closed = $cancelledAt;
                $cancelledBy = $clientId;
                $cancellationReason = $this->pick(self::CANCELLATION_REASONS);
                $cancelledAtClientRequest = true;
                break;

            case 'cancelled_by_office':
                $closed = $cancelledAt;
                $cancelledBy = $assignerId;
                $cancellationReason = $this->pick(self::CANCELLATION_REASONS);
                $previousStatusForCancel = 'open';
                break;

            case 'transferred':
                $transferCount = 1;
                $destinationOfficeId = $this->otherOfficeId($officeId, $officeIds);
                break;
        }

        DB::table('tickets')->insert([
            'id' => $id,
            'client_id' => $clientId,
            'office_id' => $officeId,
            'service_id' => $service->id,
            'origin_office_id' => $officeId,
            'current_office_id' => $destinationOfficeId,
            'title' => $this->pick(self::PREFIXES) . ' ' . $service->name,
            'description' => $this->pick(self::BODIES),
            'status' => $status,
            'transfer_count' => $transferCount,
            'resolved_at' => $resolved?->toDateTimeString(),
            'closed_at' => $closed?->toDateTimeString(),
            'cancellation_reason' => $cancellationReason,
            'resolution_note' => $resolutionNote,
            'cancelled_by_user_id' => $cancelledBy,
            'cancelled_at_client_request' => $cancelledAtClientRequest,
            'created_at' => $createdAt->toDateTimeString(),
            'updated_at' => $now->toDateTimeString(),
        ]);

        $this->recordActivity($id, $clientId, 'ticket.created', [
            'service_id' => $service->id,
            'office_id' => $officeId,
            'status' => 'submitted',
        ], $createdAt);

        $isActiveWorkflow = in_array($status, [
            'open', 'in_progress', 'waiting_for_evaluation', 'resolved', 'closed', 'transferred',
        ], true);

        if ($isActiveWorkflow) {
            $this->recordActivity($id, $assignerId, 'ticket.opened', [
                'old_status' => 'submitted',
                'new_status' => 'open',
            ], $openedAt);

            $this->ensureArtaMetric($id, (string) $service->arta_classification, $openedAt, $now);
        }

        $isAssignedWorkflow = in_array($status, ['in_progress', 'waiting_for_evaluation', 'resolved', 'closed'], true);

        if ($isAssignedWorkflow && $staffId) {
            $this->recordActivity($id, $assignerId, 'ticket.assigned', [
                'new_status' => 'in_progress',
                'staff_id' => $staffId,
            ], $assignedAt);

            DB::table('ticket_assignments')->insert([
                'ticket_id' => $id,
                'staff_id' => $staffId,
                'assigned_by' => $assignerId,
                'assigned_at' => $assignedAt->toDateTimeString(),
                'reassigned_at' => null,
            ]);

            $this->recordActivity($id, $staffId, 'ticket.accepted', [
                'old_status' => 'open',
                'new_status' => 'in_progress',
            ], $acceptedAt);

            if (mt_rand(1, 100) <= 40) {
                DB::table('ticket_claims')->insert([
                    'ticket_id' => $id,
                    'claimed_by' => $staffId,
                    'claimed_at' => $openedAt->copy()->addMinutes(mt_rand(5, 60))->toDateTimeString(),
                ]);
            }
        }

        if ($resolved) {
            $newStatus = $status === 'resolved' ? 'resolved' : 'waiting_for_evaluation';
            $this->recordActivity($id, $staffId, 'ticket.resolved', [
                'old_status' => 'in_progress',
                'new_status' => $newStatus,
            ], $resolvedAt);
        }

        if ($status === 'closed') {
            $templateId = $templateIdByOffice[$destinationOfficeId] ?? null;
            $questionIds = $templateId ? ($questionIdsByTemplate[$templateId] ?? []) : [];

            if ($templateId && $questionIds !== []) {
                $evaluationId = DB::table('ticket_evaluations')->insertGetId([
                    'ticket_id' => $id,
                    'client_id' => $clientId,
                    'template_id' => $templateId,
                    'submitted_at' => $closedAt->toDateTimeString(),
                ]);

                foreach ($questionIds as $questionId) {
                    $roll = mt_rand(1, 10);
                    $score = $roll <= 5 ? 5 : ($roll <= 8 ? 4 : 3);

                    DB::table('evaluation_responses')->insert([
                        'ticket_evaluation_id' => $evaluationId,
                        'question_id' => $questionId,
                        'answer_value' => (string) $score,
                    ]);
                }
            }

            $this->recordActivity($id, $clientId, 'ticket.evaluation_submitted', [
                'new_status' => 'closed',
            ], $closedAt);
        }

        if ($cancelledBy) {
            $this->recordActivity($id, $cancelledBy, 'ticket.cancelled', [
                'old_status' => $previousStatusForCancel,
                'new_status' => $status,
                'reason' => $cancellationReason,
                'at_client_request' => $cancelledAtClientRequest,
            ], $cancelledAt);

            if ($status === 'cancelled_by_office') {
                DB::table('office_flags')->insert([
                    'office_id' => $officeId,
                    'ticket_id' => $id,
                    'cancelled_by' => $cancelledBy,
                    'reason' => $cancellationReason,
                    'cancelled_at_client_request' => false,
                    'created_at' => $cancelledAt->toDateTimeString(),
                    'updated_at' => $cancelledAt->toDateTimeString(),
                ]);

                DB::table('offices')->where('id', $officeId)->increment('flag_count');
            }
        }

        if ($status === 'transferred') {
            $this->recordActivity($id, $assignerId, 'ticket.transferred', [
                'old_status' => 'open',
                'new_status' => 'transferred',
                'origin_office_id' => $officeId,
                'destination_office_id' => $destinationOfficeId,
                'reason' => $this->pick(self::TRANSFER_REASONS),
            ], $transferredAt);

            DB::table('ticket_transfers')->insert([
                'ticket_id' => $id,
                'origin_service_id' => $service->id,
                'origin_office_id' => $officeId,
                'destination_service_id' => $service->id,
                'destination_office_id' => $destinationOfficeId,
                'transfer_reason' => $this->pick(self::TRANSFER_REASONS),
                'transferred_by' => $assignerId,
                'transferred_at' => $transferredAt->toDateTimeString(),
            ]);
        }

        if ($isAssignedWorkflow && $staffId) {
            $this->seedComments($id, $clientId, $staffId, $acceptedAt);
        }
    }

    private function ensureEvaluationTemplates(Collection $offices): Collection
    {
        $questions = [
            ['How satisfied are you with the overall service?', 'five_star'],
            ['How satisfied are you with the response time?', 'five_star'],
            ['How would you rate the professionalism of the staff?', 'five_star'],
            ['How likely are you to recommend this office\'s service?', 'five_star'],
        ];

        $templates = new Collection();

        foreach ($offices as $office) {
            $template = EvaluationTemplate::firstOrCreate(
                ['office_id' => $office->id, 'name' => $office->name . ' Service Evaluation'],
                ['description' => 'Standard satisfaction survey for ' . $office->name, 'active' => true]
            );

            foreach ($questions as $index => [$text, $type]) {
                if (! EvaluationQuestion::where('template_id', $template->id)->where('question_text', $text)->exists()) {
                    EvaluationQuestion::create([
                        'template_id' => $template->id,
                        'question_text' => $text,
                        'question_type' => $type,
                        'sort_order' => $index + 1,
                        'required' => true,
                    ]);
                }
            }

            $templates->push($template);
        }

        return $templates;
    }

    private function ensureClients(): void
    {
        $now = Carbon::now();
        $existing = User::whereIn('email', array_map(fn (int $n): string => "client{$n}@email.test", range(3, 8)))
            ->pluck('id', 'email');

        foreach (range(3, 8) as $n) {
            $email = "client{$n}@email.test";
            if ($existing->has($email)) {
                continue;
            }

            $user = User::create([
                'name' => "Client {$n}",
                'email' => $email,
                'email_verified_at' => $now,
                'password' => 'password',
                'role' => 'client',
                'status' => 'active',
            ]);

            $user->syncRoles(['client']);
        }
    }

    private function ensureArtaMetric(string $ticketId, string $classification, Carbon $start, Carbon $now): void
    {
        $targetHours = match ($classification) {
            'simple' => 24,
            'complex' => 56,
            'highly_technical' => 80,
            default => 40,
        };

        $roll = mt_rand(1, 100);

        if ($roll <= 18) {
            $breached = true;
            $due = $start->copy()->addHours((int) round($targetHours * 0.5));
            $remaining = 0;
            $warnedAt = $due->copy()->subHours(24)->toDateTimeString();
        } elseif ($roll <= 38) {
            $breached = false;
            $due = $now->copy()->addHours(mt_rand(3, 24));
            $remaining = max(1, (int) round($due->diffInHours($now) / 8));
            $warnedAt = $now->copy()->subHours(mt_rand(1, 12))->toDateTimeString();
        } else {
            $breached = false;
            $due = $now->copy()->addDays(mt_rand(2, 12));
            $remaining = max(1, (int) round($due->diffInHours($now) / 8));
            $warnedAt = null;
        }

        DB::table('arta_metrics')->insert([
            'ticket_id' => $ticketId,
            'start_date' => $start->format('Y-m-d'),
            'due_date' => $due->format('Y-m-d'),
            'remaining_time' => $remaining,
            'breached' => $breached,
            'warned_at' => $warnedAt,
        ]);
    }

    private function seedComments(string $ticketId, int $clientId, int $staffId, Carbon $start): void
    {
        $count = mt_rand(1, 3);
        $at = $start->copy()->addMinutes(30);
        $firstIsClient = mt_rand(0, 1) === 1;

        for ($i = 0; $i < $count; $i++) {
            $isClient = $firstIsClient ? ($i % 2 === 0) : ($i % 2 === 1);

            DB::table('ticket_comments')->insert([
                'ticket_id' => $ticketId,
                'user_id' => $isClient ? $clientId : $staffId,
                'body' => $isClient ? $this->pick(self::CLIENT_COMMENTS) : $this->pick(self::STAFF_COMMENTS),
                'seen_at' => $at->copy()->addMinutes(mt_rand(10, 300))->toDateTimeString(),
                'created_at' => $at->toDateTimeString(),
                'updated_at' => $at->toDateTimeString(),
            ]);

            $at = $at->copy()->addHours(mt_rand(3, 30));
        }
    }

    private function recordActivity(string $ticketId, ?int $actorId, string $action, array $payload, Carbon $at): void
    {
        DB::table('ticket_activities')->insert([
            'ticket_id' => $ticketId,
            'actor_id' => $actorId,
            'action' => $action,
            'payload' => json_encode($payload),
            'created_at' => $at->toDateTimeString(),
            'updated_at' => $at->toDateTimeString(),
        ]);

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $actorId,
            'action' => $action,
            'module' => 'Tickets',
            'description' => $action,
            'entity_type' => 'Ticket',
            'entity_id' => $ticketId,
            'payload' => $payload,
            'ip_address' => '127.0.0.1',
            'created_at' => $at,
        ]);
    }

    private function pickStaff(int $officeId, array $staffByOffice): ?int
    {
        $staff = $staffByOffice[$officeId] ?? [];

        if ($staff === []) {
            return null;
        }

        return $staff[mt_rand(0, count($staff) - 1)];
    }

    private function pickAdminForOffice(int $officeId, array $adminByOffice, ?int $systemAdminId): ?int
    {
        $admins = $adminByOffice[$officeId] ?? [];

        if ($admins !== []) {
            return $admins[mt_rand(0, count($admins) - 1)];
        }

        return $systemAdminId;
    }

    private function otherOfficeId(int $officeId, array $officeIds): int
    {
        $others = array_values(array_filter($officeIds, fn (int $id): bool => $id !== $officeId));

        if ($others === []) {
            return $officeId;
        }

        return $others[mt_rand(0, count($others) - 1)];
    }

    private function deterministicUlid(int $index): string
    {
        $hex = hash('sha256', 'usm-agapay-ticket-' . $index);
        $ulid = '';

        for ($i = 0; $i < 26; $i++) {
            $ulid .= self::ALPHABET[hexdec(substr($hex, $i * 2, 2)) % 32];
        }

        return $ulid;
    }

    private function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }
}
