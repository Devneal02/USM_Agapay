<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\AuthorizationResult;
use App\Policies\PermissionRules;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * AuthorizationService
 *
 * Thin facade over the Gate + policy layer. For each permission it either:
 *
 *  - Returns an allowed result for super admins (mirrors the single
 *    Gate::before bypass in AppServiceProvider), or
 *  - Delegates to the owning policy method when the permission has a
 *    registered contextual rule (PermissionRules), or
 *  - Falls back to a plain Spatie permission check for global permissions.
 *
 * Business logic never inspects roles directly; it asks this service or
 * the Gate whether an action is allowed.
 */
class AuthorizationService
{
    /**
     * Check if a user can perform an action on a resource.
     *
     * @param  string  $permission  The Spatie permission slug (e.g., 'tickets.assign')
     * @param  Model|null  $resource  The resource being acted upon (optional for global checks)
     */
    public function can(User $user, string $permission, ?Model $resource = null): AuthorizationResult
    {
        // Mirrors the single Gate::before super admin bypass.
        if ($user->hasRole('system_admin')) {
            return AuthorizationResult::allowed(['bypass' => 'system_admin']);
        }

        [$policy, $method] = PermissionRules::for($permission) ?? [null, null];

        if ($policy === null) {
            return $user->can($permission)
                ? AuthorizationResult::allowed()
                : AuthorizationResult::denied('permission_denied');
        }

        $result = app($policy)->{$method}($user, $resource);

        if ($result instanceof Response) {
            return $result->allowed()
                ? AuthorizationResult::allowed()
                : AuthorizationResult::denied($this->reason($result->message()));
        }

        return $result
            ? AuthorizationResult::allowed()
            : AuthorizationResult::denied('policy_denied');
    }

    /**
     * Check multiple permissions at once for a resource.
     *
     * @param  array<string>  $permissions
     * @return array<string, AuthorizationResult>
     */
    public function canAny(User $user, array $permissions, ?Model $resource = null): array
    {
        $results = [];
        foreach ($permissions as $permission) {
            $results[$permission] = $this->can($user, $permission, $resource);
        }

        return $results;
    }

    private function reason(?string $message): string
    {
        return $message !== null && $message !== ''
            ? $message
            : 'policy_denied';
    }
}
