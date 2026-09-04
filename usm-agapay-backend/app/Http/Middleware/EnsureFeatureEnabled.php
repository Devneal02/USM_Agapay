<?php

namespace App\Http\Middleware;

use App\Domain\Feature\Services\FeatureService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureFeatureEnabled
 *
 * Enforces the system-wide feature catalog on API routes.  It inspects the
 * `permission:*` middleware attached to the current route, resolves the
 * owning feature, and:
 *
 *   -  403 `feature_disabled`   — the feature is disabled,
 *   -  503 `feature_maintenance` — the feature is under maintenance.
 *
 * Applied to the whole authenticated route group (route-level `permission:`
 * middleware is gathered via $route->gatherMiddleware()).  System admins
 * bypass enforcement to match their implicit super-admin powers.
 */
class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isSystemAdmin()) {
            return $next($request);
        }

        $route = $request->route();
        if (! $route) {
            return $next($request);
        }

        $permissions = collect($route->gatherMiddleware())
            ->filter(function (mixed $middleware): bool {
                return is_string($middleware) && str_starts_with($middleware, 'permission:');
            })
            ->map(fn (string $middleware): string => substr($middleware, strlen('permission:')))
            ->flatMap(fn (string $middleware): array => preg_split('/[|,]/', $middleware))
            ->filter()
            ->unique()
            ->values();

        if ($permissions->isEmpty()) {
            return $next($request);
        }

        $service = app(FeatureService::class);

        foreach ($permissions as $permissionSlug) {
            $block = $service->blockFor((string) $permissionSlug);
            if ($block === null) {
                continue;
            }

            if ($block['status'] === 'maintenance') {
                return response()->json([
                    'type' => '/errors/feature-maintenance',
                    'title' => 'Under Maintenance',
                    'status' => 503,
                    'code' => 'feature_maintenance',
                    'message' => $block['message'] ?: 'This feature is temporarily under maintenance.',
                    'feature' => $block['feature'],
                ], 503);
            }

            return response()->json([
                'type' => '/errors/feature-disabled',
                'title' => 'Feature Unavailable',
                'status' => 403,
                'code' => 'feature_disabled',
                'message' => 'This feature is currently disabled.',
                'feature' => $block['feature'],
            ], 403);
        }

        return $next($request);
    }
}