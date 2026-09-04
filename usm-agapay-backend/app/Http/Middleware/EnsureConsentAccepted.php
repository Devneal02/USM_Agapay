<?php

namespace App\Http\Middleware;

use App\Domain\Legal\Services\LegalDocumentService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureConsentAccepted
{
    public function __construct(
        private readonly LegalDocumentService $legalService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->isSystemAdmin()) {
            return $next($request);
        }

        // While impersonating a user, an admin is acting on that account's
        // behalf. The signup-consent gate only applies to a user's own first
        // sign-in session, never to an impersonation — so bypass it here.
        // Impersonation tokens are named `impersonation:{adminId}`.
        $token = $request->user()?->currentAccessToken();
        if ($token && str_starts_with((string) $token->name, 'impersonation:')) {
            return $next($request);
        }

        // Returning users have already been through the first-time signup
        // consent flow; never force re-consent on later logins or when a new
        // document version is published.
        if ($user->consent_prompted) {
            return $next($request);
        }

        $status = $this->legalService->getConsentStatus($user);

        $requiredTypes = ['terms', 'privacy'];
        $pending = [];

        foreach ($requiredTypes as $type) {
            // Only require consent for types that actually have a published
            // document. If no document is published yet, nothing to accept.
            if (
                ! empty($status[$type])
                && $status[$type]['document_version'] !== null
                && ! $status[$type]['consented']
            ) {
                $pending[] = [
                    'type' => $type,
                    'title' => $status[$type]['document_title'],
                    'version' => $status[$type]['document_version'],
                ];
            }
        }

        if (empty($pending)) {
            return $next($request);
        }

        return response()->json([
            'type' => 'consent_required',
            'consent_required' => true,
            'documents' => $pending,
        ], 403);
    }
}
