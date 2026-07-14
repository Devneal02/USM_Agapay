<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Models\PermissionDependency;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

/**
 * PermissionDependencyService
 *
 * Centralised business logic for resolving, validating, and safeguarding
 * the permission-dependency graph.  Extracted from {@see RoleController}
 * so the same logic can be reused by the per-user permission override
 * flow and the dependency-seeding cycle guard.
 */
class PermissionDependencyService
{
    /**
     * Recursively resolve every transitive prerequisite for the given
     * permission slugs using iterative BFS.
     *
     * @param  array<string>  $permissionSlugs
     * @return array<string>
     */
    public function resolveDependencies(array $permissionSlugs): array
    {
        $resolved = collect($permissionSlugs);
        $toCheck = collect($permissionSlugs);

        while ($toCheck->isNotEmpty()) {
            $current = $toCheck->pull(0);

            $deps = PermissionDependency::whereHas('permission', fn ($q) => $q->where('name', $current)->where('guard_name', 'web'))
                ->with('dependsOn')
                ->get()
                ->pluck('dependsOn.name')
                ->filter();

            foreach ($deps as $dep) {
                if (! $resolved->contains($dep)) {
                    $resolved->push($dep);
                    $toCheck->push($dep);
                }
            }
        }

        return $resolved->values()->all();
    }

    /**
     * Verify that every permission dependency is satisfied for the
     * provided slugs.  Returns an array of human-readable violation
     * strings — empty if all dependencies are met.
     *
     * @param  array<string>  $permissionSlugs
     * @return array<string>
     */
    public function validateDependencies(array $permissionSlugs): array
    {
        $violations = [];
        $permissionSet = collect($permissionSlugs);

        $allDeps = PermissionDependency::whereHas('permission', fn ($q) => $q->where('guard_name', 'web'))
            ->whereHas('dependsOn', fn ($q) => $q->where('guard_name', 'web'))
            ->with(['permission', 'dependsOn'])
            ->get();

        foreach ($allDeps as $dep) {
            if ($permissionSet->contains($dep->permission->name) && ! $permissionSet->contains($dep->dependsOn->name)) {
                $violations[] = "{$dep->permission->name} requires {$dep->dependsOn->name}";
            }
        }

        return $violations;
    }

    /**
     * Determines whether inserting a dependency edge from
     * $permissionId → $dependsOnId would create a cycle.
     *
     * After the new edge is added, a cycle exists if there is already
     * a path from $dependsOnId back to $permissionId in the existing
     * dependency graph.
     */
    public function wouldCreateCycle(int $permissionId, int $dependsOnId): bool
    {
        if ($permissionId === $dependsOnId) {
            return true;
        }

        $visited = [];
        $stack = [$dependsOnId];

        while (! empty($stack)) {
            $current = array_pop($stack);

            if ($current === $permissionId) {
                return true;
            }

            if (in_array($current, $visited, true)) {
                continue;
            }

            $visited[] = $current;

            $deps = PermissionDependency::where('permission_id', $current)->pluck('depends_on_id');

            foreach ($deps as $dep) {
                if (! in_array($dep, $visited, true)) {
                    $stack[] = $dep;
                }
            }
        }

        return false;
    }
}