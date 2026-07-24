<?php

namespace App\Http\Controllers\Legal;

use App\Domain\Legal\Services\LegalDocumentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicLegalController extends Controller
{
    public function __construct(
        private readonly LegalDocumentService $legalService,
    ) {}

    public function show(Request $request, string $type): JsonResponse
    {
        $doc = $this->legalService->getLatestPublished($type);

        if (! $doc) {
            abort(404, 'No published document found for this type.');
        }

        return response()->json([
            'data' => [
                'id' => $doc->id,
                'type' => $doc->type,
                'title' => $doc->title,
                'content' => $doc->content,
                'version' => $doc->version,
                'status' => $doc->status,
                'published_at' => $doc->published_at?->toISOString(),
            ],
        ]);
    }
}
