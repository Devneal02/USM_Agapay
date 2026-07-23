<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->hasRole('system_admin')) {
            return $next($request);
        }

        $allowedRoles = collect($roles)
            ->flatMap(fn (string $role) => preg_split('/[,|]/', $role))
            ->map(fn (string $role) => $this->normalizeRole($role))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (! in_array($user->role, $allowedRoles, true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }

    private function normalizeRole(string $role): ?string
    {
        return match (trim($role)) {
            'admin', 'system_admin' => 'system_admin',
            'office_admin', 'office-admin', 'office' => 'office_admin',
            'staff', 'service_staff' => 'service_staff',
            'client' => 'client',
            default => null,
        };
    }
}
