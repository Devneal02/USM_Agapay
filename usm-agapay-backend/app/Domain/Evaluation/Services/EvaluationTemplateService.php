<?php

namespace App\Domain\Evaluation\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EvaluationTemplateService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(User $actor, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = EvaluationTemplate::query()
            ->with(['office', 'questions'])
            ->withCount('services')
            ->orderBy('name');

        $this->scopeVisibleTemplates($query, $actor);
        $this->applyFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    public function find(User $actor, EvaluationTemplate $template): EvaluationTemplate
    {
        if (!empty($template->office_id)) {
            $this->ensureCanManageOffice($actor, (int) $template->office_id);
        }

        return $template->load(['office', 'questions', 'services'])->loadCount('services');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): EvaluationTemplate
    {
        if (!empty($data['office_id'])) {
            $this->ensureCanManageOffice($actor, (int) $data['office_id']);
        } else {
            $data['office_id'] = null;
        }

        return DB::transaction(function () use ($actor, $data): EvaluationTemplate {
            $template = EvaluationTemplate::create(collect($data)
                ->only(['office_id', 'name', 'description', 'active'])
                ->all());

            $this->syncQuestions($template, $data['questions']);
            $this->audit($actor, 'evaluation_template.created', $template, []);

            return $template->load(['office', 'questions'])->loadCount('services');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, EvaluationTemplate $template, array $data): EvaluationTemplate
    {
        if (!empty($template->office_id)) {
            $this->ensureCanManageOffice($actor, (int) $template->office_id);
        }

        return DB::transaction(function () use ($actor, $template, $data): EvaluationTemplate {
            $before = $template->only(['name', 'description', 'active']);

            $template->update(collect($data)
                ->only(['name', 'description', 'active'])
                ->all());

            if (array_key_exists('questions', $data)) {
                $this->syncQuestions($template, $data['questions']);
            }

            $this->audit($actor, 'evaluation_template.updated', $template, [
                'before' => $before,
                'after' => $template->refresh()->only(['name', 'description', 'active']),
            ]);

            return $template->load(['office', 'questions'])->loadCount('services');
        });
    }

    public function archive(User $actor, EvaluationTemplate $template): void
    {
        if (!empty($template->office_id)) {
            $this->ensureCanManageOffice($actor, (int) $template->office_id);
        }

        $template->update(['active' => false]);
        $this->audit($actor, 'evaluation_template.archived', $template, []);
    }

    private function scopeVisibleTemplates(Builder $query, User $actor): void
    {
        if ($actor->hasPermissionTo('evaluations.template.edit') && $actor->hasRole('system_admin')) {
            return;
        }

        $query->whereIn('office_id', $actor->offices()->pluck('offices.id'));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['office_id'])) {
            $query->where('office_id', $filters['office_id']);
        }

        if (array_key_exists('active', $filters)) {
            $query->where('active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     */
    private function syncQuestions(EvaluationTemplate $template, array $questions): void
    {
        $template->questions()->delete();

        foreach ($questions as $index => $question) {
            $template->questions()->create([
                'question_text' => $question['question_text'],
                'question_type' => $question['question_type'],
                'options' => $question['options'] ?? null,
                'sort_order' => $question['sort_order'] ?? $index,
                'required' => $question['required'] ?? true,
            ]);
        }
    }

    private function ensureCanManageOffice(User $actor, int $officeId): void
    {
        if (! $actor->canManageOffice($officeId)) {
            throw new AuthorizationException('You are not allowed to manage this office.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function audit(User $actor, string $action, EvaluationTemplate $template, array $payload): void
    {
        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $actor->id,
            'action' => $action,
            'module' => 'Evaluations',
            'description' => match ($action) {
                'evaluation_template.created' => "Created evaluation template: {$template->name}",
                'evaluation_template.updated' => "Updated evaluation template: {$template->name}",
                'evaluation_template.archived' => "Archived evaluation template: {$template->name}",
                default => "Updated evaluation template: {$template->name}",
            },
            'entity_type' => 'EvaluationTemplate',
            'entity_id' => (string) $template->id,
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }
}
