<?php

namespace App\Policies\Support;

use Illuminate\Auth\Access\Response;

/**
 * Fluent policy result builder.
 *
 * Composes independent context rules into a single allow/deny Response
 * while preserving the first denial reason. Keeps policy methods small:
 *
 *     return (new PolicyGuard)
 *         ->denyIf(! $user->can('tickets.assign'), 'permission_denied')
 *         ->denyIf(! $this->belongsToOffice($user, $ticket), 'office_mismatch')
 *         ->denyIf($ticket->assignment, 'already_assigned')
 *         ->response();
 */
class PolicyGuard
{
    private ?string $reason = null;

    public function denyIf(bool $condition, string $reason): static
    {
        if ($this->reason === null && $condition) {
            $this->reason = $reason;
        }

        return $this;
    }

    public function allowIf(bool $condition, string $reason): static
    {
        return $this->denyIf(! $condition, $reason);
    }

    public function allowed(): bool
    {
        return $this->reason === null;
    }

    public function response(): Response
    {
        return $this->allowed() ? Response::allow() : Response::deny($this->reason);
    }
}
