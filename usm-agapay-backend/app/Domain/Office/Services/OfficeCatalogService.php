<?php

namespace App\Domain\Office\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OfficeCatalogService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Office::query()
            ->with('schedules')
            ->withCount(['services', 'staff'])
            ->orderBy('name');

        $this->applyFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    public function find(Office $office): Office
    {
        return $office->load(['schedules', 'services'])
            ->loadCount(['services', 'staff']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Office
    {
        return DB::transaction(function () use ($data): Office {
            $office = Office::create($this->officePayload($data));
            $this->syncSchedules($office, $data['schedules'] ?? null);

            return $this->find($office);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Office $office, array $data): Office
    {
        $this->ensureCanUpdate($actor, $office, $data);

        return DB::transaction(function () use ($office, $data): Office {
            $office->update($this->officePayload($data));

            // Always synchronize schedules. If schedules are not provided, null will clear schedules.
            $this->syncSchedules($office, $data['schedules'] ?? null);

            return $this->find($office->refresh());
        });
    }

    public function delete(Office $office): void
    {
        $hasTickets = Ticket::query()
            ->where(function (Builder $query) use ($office): void {
                $query->where('office_id', $office->id)
                    ->orWhere('origin_office_id', $office->id)
                    ->orWhere('current_office_id', $office->id);
            })
            ->exists();

        if ($hasTickets) {
            throw new ConflictHttpException('Office has tickets and cannot be deleted.');
        }

        $office->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureCanUpdate(User $actor, Office $office, array $data): void
    {
        if (! $actor->canManageOffice($office)) {
            throw new AuthorizationException('You are not allowed to manage this office.');
        }

        if (! $actor->hasPermissionTo('offices.manage')) {
            if (array_key_exists('code', $data) || array_key_exists('active', $data)) {
                throw new AuthorizationException('You lack permission to change office code or active status.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (array_key_exists('active', $filters)) {
            $query->where('active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function officePayload(array $data): array
    {
        return collect($data)
            ->only(['name', 'code', 'description', 'active'])
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $schedules
     */
    private function syncSchedules(Office $office, ?array $schedules): void
    {
        if ($schedules === null) {
            return;
        }

        $office->schedules()->delete();

        foreach ($schedules as $schedule) {
            $isClosed = filter_var($schedule['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $office->schedules()->create([
                'day_of_week' => (int) $schedule['day_of_week'],
                'open_time' => $isClosed ? null : ($schedule['open_time'] ?? null),
                'close_time' => $isClosed ? null : ($schedule['close_time'] ?? null),
                'is_closed' => $isClosed,
            ]);
        }
    }
}
