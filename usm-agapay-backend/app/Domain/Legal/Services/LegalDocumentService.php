<?php

namespace App\Domain\Legal\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Auth\Models\User;
use App\Domain\Legal\Models\LegalDocument;
use App\Domain\Legal\Models\UserConsent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LegalDocumentService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function list(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = LegalDocument::query()
            ->with(['createdBy' => fn ($q) => $q->withTrashed(), 'updatedBy' => fn ($q) => $q->withTrashed()])
            ->latest();

        $this->applyFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    public function find(LegalDocument $doc): LegalDocument
    {
        return $doc->load(['createdBy' => fn ($q) => $q->withTrashed(), 'updatedBy' => fn ($q) => $q->withTrashed()]);
    }

    public function createDraft(array $data, ?User $user = null): LegalDocument
    {
        $nextVersion = LegalDocument::where('type', $data['type'])->max('version') + 1;

        return LegalDocument::create([
            'type' => $data['type'],
            'title' => $data['title'],
            'content' => $data['content'],
            'version' => $nextVersion,
            'status' => 'draft',
            'created_by' => $user?->id,
            'updated_by' => $user?->id,
        ]);
    }

    public function updateDraft(LegalDocument $doc, array $data, ?User $user = null): LegalDocument
    {
        if ($doc->status !== 'draft') {
            abort(422, 'Only draft documents can be edited.');
        }

        $doc->update([
            'title' => $data['title'] ?? $doc->title,
            'content' => $data['content'] ?? $doc->content,
            'updated_by' => $user?->id,
        ]);

        return $doc->refresh()->load(['createdBy' => fn ($q) => $q->withTrashed(), 'updatedBy' => fn ($q) => $q->withTrashed()]);
    }

    public function publish(LegalDocument $doc, ?Request $request = null): LegalDocument
    {
        if ($doc->status !== 'draft') {
            abort(422, 'Only draft documents can be published.');
        }

        return \DB::transaction(function () use ($doc, $request) {
            LegalDocument::where('type', $doc->type)
                ->where('status', 'published')
                ->update(['status' => 'archived']);

            $doc->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            $this->audit->log(
                action: 'legal.document.published',
                module: 'Legal & Consent',
                description: "Published {$doc->title} v{$doc->version}",
                entityType: 'LegalDocument',
                entityId: (string) $doc->id,
                payload: ['type' => $doc->type, 'version' => $doc->version],
                request: $request,
            );

            return $doc->refresh()->load(['createdBy' => fn ($q) => $q->withTrashed(), 'updatedBy' => fn ($q) => $q->withTrashed()]);
        });
    }

    public function archive(LegalDocument $doc, ?Request $request = null): LegalDocument
    {
        if ($doc->status !== 'published') {
            abort(422, 'Only published documents can be archived.');
        }

        $doc->update(['status' => 'archived']);

        $this->audit->log(
            action: 'legal.document.archived',
            module: 'Legal & Consent',
            description: "Archived {$doc->title} v{$doc->version}",
            entityType: 'LegalDocument',
            entityId: (string) $doc->id,
            payload: ['type' => $doc->type, 'version' => $doc->version],
            request: $request,
        );

        return $doc->refresh()->load(['createdBy' => fn ($q) => $q->withTrashed(), 'updatedBy' => fn ($q) => $q->withTrashed()]);
    }

    public function getLatestPublished(string $type): ?LegalDocument
    {
        return LegalDocument::where('type', $type)
            ->where('status', 'published')
            ->latest('version')
            ->first();
    }

    public function getConsentStatus(User $user): array
    {
        $types = ['terms', 'privacy'];

        $result = [];
        $requiresConsent = false;
        foreach ($types as $type) {
            $latest = $this->getLatestPublished($type);
            $consented = false;
            $accepted_at = null;

            if ($latest) {
                $consent = UserConsent::where('user_id', $user->id)
                    ->where('legal_document_id', $latest->id)
                    ->where('document_version', $latest->version)
                    ->first();

                $consented = $consent !== null;
                $accepted_at = $consent?->accepted_at?->toISOString();

                if (! $consented) {
                    $requiresConsent = true;
                }
            }

            $result[$type] = [
                'type' => $type,
                'consented' => $consented,
                'accepted_at' => $accepted_at,
                'document_version' => $latest?->version,
                'document_title' => $latest?->title,
            ];
        }

        // A recorded consent at ANY point means the user has already been
        // through the signup-consent flow. Trust that over the `consent_prompted`
        // flag so accepted users are never re-prompted, even if the flag was
        // missing (e.g. accounts created before the flag existed).
        $everConsented = UserConsent::where('user_id', $user->id)->exists();

        $result['ever_consented'] = $everConsented;
        $result['requires_consent'] = $requiresConsent && ! ($user->consent_prompted || $everConsented);

        return $result;
    }

    public function acceptDocument(User $user, LegalDocument $doc, ?Request $request = null): UserConsent
    {
        if ($doc->status !== 'published') {
            abort(422, 'Only published documents can be accepted.');
        }

        // Any acceptance — even of an already-recorded document/version —
        // completes the signup-consent flow. This is set up-front so users who
        // accept (or simply have) a recorded consent are never prompted again,
        // regardless of why the flag was previously missing.
        if (! $user->consent_prompted) {
            $user->update(['consent_prompted' => true]);
        }

        $existing = UserConsent::where('user_id', $user->id)
            ->where('legal_document_id', $doc->id)
            ->where('document_version', $doc->version)
            ->first();

        if ($existing) {
            return $existing;
        }

        $consent = UserConsent::create([
            'user_id' => $user->id,
            'legal_document_id' => $doc->id,
            'document_version' => $doc->version,
            'accepted_at' => now(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);

        $this->audit->log(
            action: 'legal.consent.accepted',
            module: 'Legal & Consent',
            description: "{$user->name} accepted {$doc->title} v{$doc->version}",
            entityType: 'UserConsent',
            entityId: (string) $consent->id,
            payload: [
                'user_id' => $user->id,
                'document_type' => $doc->type,
                'document_version' => $doc->version,
            ],
            actor: $user,
            request: $request,
        );

        return $consent;
    }

    public function history(string $type): Collection
    {
        return LegalDocument::where('type', $type)
            ->with(['createdBy' => fn ($q) => $q->withTrashed(), 'updatedBy' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('version')
            ->get();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }
    }
}
