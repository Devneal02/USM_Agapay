<?php

namespace App\Domain\Service\Services;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Domain\ARTA\Services\ARTADateCalculator;
use App\Domain\Auth\Models\User;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ServiceCatalogService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(User $actor, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Service::query()
            ->with('office')
            ->orderBy('name');

        $this->applyVisibility($query, $actor, $filters);
        $this->applyFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    public function find(Service $service): Service
    {
        return $service->load('office');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Service
    {
        $this->ensureCanManageOffice($actor, (int) $data['office_id']);

        return $this->find(Service::create($this->payload($data)));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Service $service, array $data): Service
    {
        $this->ensureCanManageOffice($actor, (int) $service->office_id);

        if (array_key_exists('office_id', $data)) {
            $this->ensureCanManageOffice($actor, (int) $data['office_id']);
        }

        $oldClassification = $service->arta_classification;

        $service->update($this->payload($data));

        if (
            isset($data['arta_classification'])
            && $data['arta_classification'] !== $oldClassification
        ) {
            $this->recalculateArtaMetrics($service, $data['arta_classification']);
        }

        return $this->find($service->refresh());
    }

    public function delete(User $actor, Service $service): void
    {
        $this->ensureCanManageOffice($actor, (int) $service->office_id);

        if ($service->tickets()->exists()) {
            throw new ConflictHttpException('Service has tickets and cannot be deleted.');
        }

        $service->delete();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyVisibility(Builder $query, User $actor, array $filters): void
    {
        $isManagementView = filter_var($filters['manage'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($isManagementView && $actor->can('office.services.view')) {
            // Preserve the assigned-office default for callers without an
            // explicit selection. System admins can manage the full catalog.
            if (empty($filters['office_id']) && ! $actor->isSystemAdmin()) {
                $officeIds = $actor->offices()->pluck('offices.id');
                if ($officeIds->isNotEmpty()) {
                    $query->whereIn('office_id', $officeIds);
                }
            }

            return;
        }

        $query->where('active', true)
            ->whereHas('office', fn (Builder $query) => $query->where('active', true));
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

        if (! empty($filters['arta_classification'])) {
            $query->where('arta_classification', $filters['arta_classification']);
        }

        if (! empty($filters['priority_level'])) {
            $query->where('priority_level', $filters['priority_level']);
        }

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('office', function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        $payload = collect($data)
            ->only([
                'office_id',
                'name',
                'description',
                'arta_classification',
                'priority_level',
                'active',
                'evaluation_template_id',
            ])
            ->all();

        return $payload;
    }

    private function ensureCanManageOffice(User $actor, int $officeId): void
    {
        if (! $actor->canManageOffice($officeId)) {
            throw new AuthorizationException('You are not allowed to manage this office.');
        }
    }

    private function recalculateArtaMetrics(Service $service, string $newClassification): void
    {
        $calculator = app(ARTADateCalculator::class);

        $ticketIds = Ticket::where('service_id', $service->id)
            ->whereIn('status', ['submitted', 'open', 'in_progress'])
            ->pluck('id');

        if ($ticketIds->isEmpty()) {
            return;
        }

        ARTAMetric::whereIn('ticket_id', $ticketIds)
            ->each(function (ARTAMetric $metric) use ($calculator, $service, $newClassification) {
                $dates = $calculator->calculate(
                    $service->office_id,
                    $metric->start_date,
                    $newClassification,
                );

                $metric->update([
                    'due_date' => $dates->due_date,
                    'remaining_time' => $calculator->getRemainingWorkingHours(
                        $service->office_id,
                        now(),
                        $dates->due_date,
                    ),
                    'arta_classification' => $newClassification,
                ]);
            });
    }
}
