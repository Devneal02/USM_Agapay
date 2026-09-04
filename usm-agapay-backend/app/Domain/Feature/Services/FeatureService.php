<?php

namespace App\Domain\Feature\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Auth\Models\User;
use App\Domain\Feature\Models\Feature;
use App\Domain\Feature\Models\FeatureStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * FeatureService
 *
 * Central registry for the system-wide feature catalog and its runtime
 * status.  Responsible for:
 *   - resolving whether a permission slug belongs to a feature that is
 *     currently disabled or under maintenance (used by the
 *     EnsureFeatureEnabled middleware),
 *   - applying status changes (active / disabled / maintenance), which
 *     record a per-feature history entry and an audit-log row.
 *
 * Instances are resolved fresh per request (non-singleton), so the
 * per-request registry is never shared across requests or tests.
 */
class FeatureService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {
        $this->nonActiveFeaturesCache = null;
    }

    private ?Collection $nonActiveFeaturesCache = null;

    /**
     * Whether the given permission slug is currently blocked by a feature
     * that is disabled or under maintenance.
     *
     * @return array{status: string, feature: string, message: ?string}|null
     *         null when the permission is not governed by a non-active feature.
     */
    public function blockFor(string $permissionSlug): ?array
    {
        if ($permissionSlug === ''
            || str_starts_with($permissionSlug, 'features.')
            || str_starts_with($permissionSlug, 'consent.')) {
            // The Feature Management module itself is never blocked so the
            // operator can always recover, and the consent flow is permanently
            // non-blockable so users are never stranded on the consent gate.
            return null;
        }

        $feature = $this->nonActiveFeatures()
            ->first(fn (Feature $feature): bool => in_array($permissionSlug, $feature->permissions ?? [], true));

        if (! $feature) {
            return null;
        }

        return [
            'status' => $feature->status,
            'feature' => $feature->key,
            'message' => $feature->maintenance_message,
        ];
    }

    /**
     * All features that are not currently active, keyed for middleware checks.
     *
     * @return Collection<int, Feature>
     */
    public function nonActiveFeatures(): Collection
    {
        if ($this->nonActiveFeaturesCache !== null) {
            return $this->nonActiveFeaturesCache;
        }

        $this->nonActiveFeaturesCache = Feature::query()
            ->whereIn('status', [Feature::STATUS_DISABLED, Feature::STATUS_MAINTENANCE])
            ->get();

        return $this->nonActiveFeaturesCache;
    }

    /**
     * Forget the per-request memoisation (called after a status change so
     * subsequent middleware checks within the same request see new state).
     */
    public function forget(): void
    {
        $this->nonActiveFeaturesCache = null;
    }

    /**
     * The full catalog for the admin page: each feature plus its most recent
     * status history entry (who changed it and when).
     */
    public function catalog(): Collection
    {
        return Feature::query()
            ->with('latestHistory.actor:id,name,email')
            ->orderBy('order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Minimal catalog for the authenticated frontend (navigation hiding and
     * in-page maintenance notices).
     */
    public function publicCatalog(): Collection
    {
        return Feature::query()
            ->orderBy('order')
            ->orderBy('id')
            ->get(['key', 'name', 'group', 'status', 'maintenance_message']);
    }

    /**
     * Apply a new status to a feature, record history + audit, and clear the
     * per-request registry.
     */
    public function setStatus(
        Feature $feature,
        string $status,
        ?string $note = null,
        ?string $maintenanceMessage = null,
        ?User $actor = null,
        ?Request $request = null,
    ): FeatureStatusHistory {
        $previous = $feature->status;

        $feature->status = $status;
        $feature->maintenance_message = $status === Feature::STATUS_MAINTENANCE
            ? ($maintenanceMessage !== null && $maintenanceMessage !== '' ? $maintenanceMessage : null)
            : null;
        $feature->save();
        $this->forget();

        $actor ??= request()->user();

        $history = FeatureStatusHistory::create([
            'feature_id' => $feature->id,
            'status' => $status,
            'note' => $note,
            'actor_id' => $actor?->id,
        ]);

        $this->auditLogger->log(
            actor: $actor,
            action: 'feature.status_changed',
            module: 'Feature Management',
            description: sprintf(
                'Feature "%s" status changed from %s to %s',
                $feature->name,
                $previous,
                $status,
            ),
            entityType: 'Feature',
            entityId: (string) $feature->id,
            payload: [
                'feature_key' => $feature->key,
                'from' => $previous,
                'to' => $status,
                'note' => $note,
                'maintenance_message' => $feature->maintenance_message,
            ],
            request: $request,
        );

        return $history;
    }
}