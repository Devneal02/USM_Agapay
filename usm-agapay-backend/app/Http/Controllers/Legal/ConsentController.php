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
            'document_ids' => ['required', 'array'],
            'document_ids.*' => ['integer', 'exists:legal_documents,id'],
        ]);

        $accepted = [];

        foreach ($validated['document_ids'] as $docId) {
            $doc = \App\Domain\Legal\Models\LegalDocument::findOrFail($docId);

            if ($doc->status !== 'published') {
                continue;
            }

            $consent = $this->legalService->acceptDocument(
                $request->user(),
                $doc,
                $request,
            );

            $accepted[] = [
                'type' => $doc->type,
                'document_version' => $doc->version,
                'accepted_at' => $consent->accepted_at->toISOString(),
            ];
        }

        return response()->json([
            'data' => [
                'accepted' => $accepted,
                'message' => 'Documents accepted successfully.',
            ],
        ], 201);
    }
}
