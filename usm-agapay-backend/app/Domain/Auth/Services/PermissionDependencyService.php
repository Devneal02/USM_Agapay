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
 *
 * Dependency types:
 *   'required' — must have ALL listed prerequisites (AND, default)
 *   'any'      — must have AT LEAST ONE from the group (OR)
 *                 All entries sharing the same group_key form one OR group.
 */
class PermissionDependencyService
{
    /**
     * Recursively resolve every transitive prerequisite for the given
     * permission slugs using iterative BFS.
     *
     * For OR groups (type='any', shared group_key): only ONE prerequisite
     * from the group needs to be present to satisfy the dependency.
     * OR-group prerequisites that are already satisfied by another
     * member of the same group are not forced into the result.
     *
     * @param  array<string>  $permissionSlugs
     * @return array<string>
     */
    public function resolveDependencies(array $permissionSlugs): array
    {
        $resolved = array_values(array_unique($permissionSlugs));
        $toCheck = $resolved;

        while (! empty($toCheck)) {
            $deps = PermissionDependency::whereHas('permission', fn ($q) => $q->whereIn('name', $toCheck)->where('guard_name', 'web'))
                ->with(['permission', 'dependsOn'])
                ->get();

            $toCheck = [];

            // Group dependencies by (permission, group_key) so we can handle OR groups
            $orGroups = [];
            $andDeps = [];

            foreach ($deps as $dep) {
                if ($dep->type === 'any' && $dep->group_key !== null) {
                    $groupKey = $dep->permission->name . '|' . $dep->group_key;
                    $orGroups[$groupKey][] = $dep;
                } else {
                    $andDeps[] = $dep;
                }
            }

            // Handle AND dependencies: always require
            foreach ($andDeps as $dep) {
                $depName = $dep->dependsOn?->name;
                if ($depName && ! in_array($depName, $resolved, true)) {
                    $resolved[] = $depName;
                    $toCheck[] = $depName;
                }
            }

            // Handle OR groups: require at least ONE from the group
            foreach ($orGroups as $groupKey => $groupDeps) {
                $alreadySatisfied = false;
                foreach ($groupDeps as $dep) {
                    if (in_array($dep->dependsOn->name, $resolved, true)) {
                        $alreadySatisfied = true;
                        break;
                    }
                }

                if (! $alreadySatisfied) {
                    // No member of this OR group is resolved yet — force-add the first option
                    $firstDep = $groupDeps[0];
                    $depName = $firstDep->dependsOn->name;
                    if (! in_array($depName, $resolved, true)) {
                        $resolved[] = $depName;
                        $toCheck[] = $depName;
                    }
                }
            }
        }

        return $resolved;
    }

    /**
     * Verify that every permission dependency is satisfied for the
     * provided slugs.  Returns an array of human-readable violation
     * strings — empty if all dependencies are met.
     *
     * For OR groups: no violation if at least one member of the group
     * is present in the permission set.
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

        // Collect OR groups: key = (permission_name + group_key), value = array of depends_on names
        $orGroups = [];
        $andDeps = [];

        foreach ($allDeps as $dep) {
            if ($dep->type === 'any' && $dep->group_key !== null) {
                $groupKey = $dep->permission->name . '|' . $dep->group_key;
                $orGroups[$groupKey][] = $dep;
            } else {
                $andDeps[] = $dep;
            }
        }

        // Validate AND dependencies
        foreach ($andDeps as $dep) {
            if ($permissionSet->contains($dep->permission->name) && ! $permissionSet->contains($dep->dependsOn->name)) {
                $violations[] = "{$dep->permission->name} requires {$dep->dependsOn->name}";
            }
        }

        // Validate OR groups
        foreach ($orGroups as $groupKey => $groupDeps) {
            $permissionName = $groupDeps[0]->permission->name;

            if (! $permissionSet->contains($permissionName)) {
                continue; // Permission itself not requested, skip
            }

            $anySatisfied = false;
            $options = [];
            foreach ($groupDeps as $dep) {
                $options[] = $dep->dependsOn->name;
                if ($permissionSet->contains($dep->dependsOn->name)) {
                    $anySatisfied = true;
                }
            }

            if (! $anySatisfied) {
                $optionsStr = implode(' or ', $options);
                $violations[] = "{$permissionName} requires one of: {$optionsStr}";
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
