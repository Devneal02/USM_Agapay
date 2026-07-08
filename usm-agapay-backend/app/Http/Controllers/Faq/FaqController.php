<?php

namespace App\Http\Controllers\Faq;

use App\Domain\Faq\Models\Faq;
use App\Domain\Faq\Services\FaqCatalogService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faq\IndexFaqRequest;
use App\Http\Requests\Faq\StoreFaqRequest;
use App\Http\Requests\Faq\UpdateFaqRequest;
use App\Http\Resources\Faq\FaqResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FaqController extends Controller
{
    use QueryFilterTrait;

    public function __construct(private readonly FaqCatalogService $faqs) {}

    public function index(IndexFaqRequest $request): JsonResponse
    {
        $paginator = $this->faqs->list(
            $request->validated(),
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator, FaqResource::class);
    }

    public function store(StoreFaqRequest $request): JsonResponse
    {
        return (new FaqResource($this->faqs->create($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Faq $faq): JsonResponse
    {
        return (new FaqResource($this->faqs->find($faq)))
            ->response();
    }

    public function update(UpdateFaqRequest $request, Faq $faq): JsonResponse
    {
        return (new FaqResource($this->faqs->update($faq, $request->validated())))
            ->response();
    }

    public function destroy(Request $request, Faq $faq): Response
    {
        $this->faqs->delete($faq);

        return response()->noContent();
    }
}
