<?php

namespace App\Domain\Report\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared business-context scoping for dashboard and report queries.
 *
 * Decides which tickets a user may see based on their permissions and
 * office membership (business context) — not on the frontend role shape.
 * This is the single source of truth used by report and dashboard
 * controllers so every "summary" endpoint scopes identically.
 */
class TicketVisibilityService
{
    /**
     * Base ticket query scoped to what the user can see.
     *
     * Scoping rules (permission/business-context driven):
     *   - System admins see every ticket.
     *   - Users who manage or route tickets (assign / transfer / open) see
     *     tickets filed by themselves plus tickets currently in the offices
     *     they belong to.
     *   - Users who only resolve tickets (service staff) see tickets they
     *     filed plus tickets assigned to them — not the whole office pool.
     *   - Everyone else sees tickets they filed plus tickets assigned to
     *     them (e.g. staff assigned a ticket without the open permission).
     *
     * @return Builder<Ticket>
     */
    public function query(User $user): Builder
    {
        $query = Ticket::query();

        if ($user->isSystemAdmin()) {
            return $query;
        }

        if ($user->hasAnyPermission(['tickets.assign', 'tickets.transfer', 'tickets.open'])) {
            $officeIds = $user->offices()->pluck('offices.id');

            return $query->where(function (Builder $q) use ($user, $officeIds) {
                $q->where('client_id', $user->getKey())
                  ->orWhereIn('current_office_id', $officeIds);
            });
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('client_id', $user->getKey())
              ->orWhereHas('assignment', function (Builder $a) use ($user) {
                  $a->where('staff_id', $user->getKey());
              });
        });
    }
}
