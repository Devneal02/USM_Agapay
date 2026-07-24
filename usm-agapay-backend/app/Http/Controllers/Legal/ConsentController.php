<?php

namespace App\Http\Controllers\Legal;

use App\Domain\Legal\Services\LegalDocumentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsentController extends Controller
{
    public function __construct(
        private readonly LegalDocumentService $legalService,
    ) {}

    public function status(Request $request): JsonResponse
    {
        $status = $this->legalService->getConsentStatus($request->user());

        return response()->json([
            'data' => $status,
        ]);
    }

    public function accept(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:terms,privacy,cookie'],
        ]);

        $doc = $this->legalService->getLatestPublished($validated['type']);

        if (! $doc) {
            abort(404, 'No published document found for this type.');
        }

        $consent = $this->legalService->acceptDocument(
            $request->user(),
            $doc,
            $request,
        );

        return response()->json([
            'data' => [
                'type' => $doc->type,
                'document_version' => $doc->version,
                'accepted_at' => $consent->accepted_at->toISOString(),
            ],
        ], 201);
    }
}
