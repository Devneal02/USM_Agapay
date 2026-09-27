<?php

namespace App\Http\Controllers\Legal;

use App\Domain\Legal\Models\LegalDocument;
use App\Domain\Legal\Services\LegalDocumentService;
use App\Http\Controllers\Controller;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminLegalController extends Controller
{
    use QueryFilterTrait;

    public function __construct(
        private readonly LegalDocumentService $legalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'in:terms,privacy,cookie'],
            'status' => ['nullable', 'string', 'in:draft,published,archived'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginator = $this->legalService->list(
            $validated,
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:terms,privacy,cookie'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);

        $doc = $this->legalService->createDraft($validated, $request->user());

        return response()->json([
            'data' => $this->payload($doc),
        ], 201);
    }

    public function show(LegalDocument $legal_document): JsonResponse
    {
        $this->authorize('view', $legal_document);

        return response()->json([
            'data' => $this->payload($this->legalService->find($legal_document)),
        ]);
    }

    public function update(Request $request, LegalDocument $legal_document): JsonResponse
    {
        $this->authorize('update', $legal_document);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string'],
        ]);

        $doc = $this->legalService->updateDraft($legal_document, $validated, $request->user());

        return response()->json([
            'data' => $this->payload($doc),
        ]);
    }

    public function publish(Request $request, LegalDocument $legal_document): JsonResponse
    {
        $this->authorize('publish', $legal_document);

        $doc = $this->legalService->publish($legal_document, $request);

        return response()->json([
            'data' => $this->payload($doc),
        ]);
    }

    public function archive(Request $request, LegalDocument $legal_document): JsonResponse
    {
        $this->authorize('publish', $legal_document);

        $doc = $this->legalService->archive($legal_document, $request);

        return response()->json([
            'data' => $this->payload($doc),
        ]);
    }

    public function history(string $type): JsonResponse
    {
        $this->authorize('viewAny', LegalDocument::class);

        $versions = $this->legalService->history($type);

        return response()->json([
            'data' => $versions->map(fn (LegalDocument $doc) => $this->payload($doc)),
        ]);
    }

    public function preview(LegalDocument $legal_document): JsonResponse
    {
        $this->authorize('view', $legal_document);

        return response()->json([
            'data' => $this->payload($legal_document->load(['createdBy' => fn ($q) => $q->withTrashed(), 'updatedBy' => fn ($q) => $q->withTrashed()])),
        ]);
    }

    private function payload(LegalDocument $doc): array
    {
        return [
            'id' => $doc->id,
            'type' => $doc->type,
            'title' => $doc->title,
            'content' => $doc->content,
            'version' => $doc->version,
            'status' => $doc->status,
            'published_at' => $doc->published_at?->toISOString(),
            'created_at' => $doc->created_at?->toISOString(),
            'updated_at' => $doc->updated_at?->toISOString(),
            'created_by' => $doc->relationLoaded('createdBy') && $doc->createdBy ? [
                'id' => $doc->createdBy->id,
                'name' => $doc->createdBy->name,
            ] : null,
            'updated_by' => $doc->relationLoaded('updatedBy') && $doc->updatedBy ? [
                'id' => $doc->updatedBy->id,
                'name' => $doc->updatedBy->name,
            ] : null,
        ];
    }
}
