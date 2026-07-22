<?php

namespace App\Domain\Evaluation\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationResponse;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EvaluationService
{
    public function templateForTicket(User $client, string $ticketId): EvaluationTemplate
    {
        // Any user can be a client of their own ticket. The ownership is verified by the query below.

        $ticket = Ticket::query()
            ->with(['service', 'evaluation'])
            ->where('client_id', $client->id)
            ->where('status', 'waiting_for_evaluation')
            ->findOrFail($ticketId);

        if ($ticket->evaluation) {
            throw new ConflictHttpException('Ticket has already been evaluated.');
        }

        return $this->templateFor($ticket);
    }

    /**
     * @param  array<int|string, mixed>  $answers
     */
    public function submit(User $client, string $ticketId, array $answers): TicketEvaluation
    {
        // Any user can be a client of their own ticket. The ownership is verified by the query below.

        return DB::transaction(function () use ($client, $ticketId, $answers): TicketEvaluation {
            $ticket = Ticket::query()
                ->with(['service', 'evaluation'])
                ->where('client_id', $client->id)
                ->lockForUpdate()
                ->findOrFail($ticketId);

            if ($ticket->status !== 'waiting_for_evaluation') {
                throw new ConflictHttpException('Only tickets awaiting evaluation can be evaluated.');
            }

            if ($ticket->evaluation) {
                throw new ConflictHttpException('Ticket has already been evaluated.');
            }

            $template = $this->templateFor($ticket);
            $this->validateAnswers($template, $answers);

            $evaluation = TicketEvaluation::create([
                'ticket_id' => $ticket->id,
                'client_id' => $client->id,
                'template_id' => $template->id,
                'submitted_at' => now(),
            ]);

            foreach ($answers as $questionId => $value) {
                EvaluationResponse::create([
                    'ticket_evaluation_id' => $evaluation->id,
                    'question_id' => $questionId,
                    'answer_value' => is_array($value) ? json_encode($value) : (string) $value,
                ]);
            }

            $ticket->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            $ticket->activities()->create([
                'actor_id' => $client->id,
                'action' => 'ticket.evaluation_submitted',
                'payload' => [
                    'template_id' => $template->id,
                    'new_status' => 'closed',
                ],
            ]);

            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $client->id,
                'action' => 'ticket.evaluation_submitted',
                'module' => 'Evaluations',
                'description' => 'Submitted evaluation for ticket',
                'entity_type' => 'Ticket',
                'entity_id' => $ticket->id,
                'payload' => [
                    'template_id' => $template->id,
                    'new_status' => 'closed',
                ],
                'created_at' => now(),
            ]);

            return $evaluation->load(['ticket', 'template', 'responses']);
        });
    }

    private function templateFor(Ticket $ticket): EvaluationTemplate
    {
        $template = null;

        if ($ticket->service?->evaluation_template_id) {
            $template = EvaluationTemplate::query()
                ->with(['office', 'questions'])
                ->whereKey($ticket->service->evaluation_template_id)
                ->where('active', true)
                ->first();
        }

        $template ??= EvaluationTemplate::query()
            ->with(['office', 'questions'])
            ->where('office_id', $ticket->current_office_id)
            ->where('active', true)
            ->oldest('id')
            ->first();

        if (! $template) {
            throw ValidationException::withMessages([
                'template' => 'No active evaluation template is available for this ticket.',
            ]);
        }

        return $template;
    }

    /**
     * @param  array<int|string, mixed>  $answers
     */
    private function validateAnswers(EvaluationTemplate $template, array $answers): void
    {
        foreach ($template->questions as $question) {
            if (! $question->required) {
                continue;
            }

            if (! array_key_exists((string) $question->id, $answers) && ! array_key_exists($question->id, $answers)) {
                throw ValidationException::withMessages([
                    'answers' => "Question [{$question->id}] is required.",
                ]);
            }
        }
    }
}
