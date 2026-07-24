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

        if ($user->hasRole('system_admin')) {
            return $next($request);
        }

        $status = $this->legalService->getConsentStatus($user);

        $requiredTypes = ['terms', 'privacy'];
        $pending = [];

        foreach ($requiredTypes as $type) {
            if (! empty($status[$type]) && ! $status[$type]['consented']) {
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
