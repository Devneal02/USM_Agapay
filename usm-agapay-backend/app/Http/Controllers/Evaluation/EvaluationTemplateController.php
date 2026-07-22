<?php

namespace App\Http\Controllers\Evaluation;

use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Services\EvaluationTemplateService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluation\IndexEvaluationTemplateRequest;
use App\Http\Requests\Evaluation\StoreEvaluationTemplateRequest;
use App\Http\Requests\Evaluation\UpdateEvaluationTemplateRequest;
use App\Http\Resources\EvaluationTemplateResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class EvaluationTemplateController extends Controller
{
    use QueryFilterTrait;

    public function __construct(private readonly EvaluationTemplateService $templates)
    {
        $this->authorizeResource(EvaluationTemplate::class, 'evaluation_template');
    }

    public function index(IndexEvaluationTemplateRequest $request): JsonResponse
    {
        $paginator = $this->templates->list(
            $request->user(),
            $request->validated(),
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator, EvaluationTemplateResource::class);
    }

    public function store(StoreEvaluationTemplateRequest $request): JsonResponse
    {
        return (new EvaluationTemplateResource($this->templates->create(
            $request->user(),
            $request->validated(),
        )))
            ->response()
            ->setStatusCode(201);
    }

    public function show(IndexEvaluationTemplateRequest $request, EvaluationTemplate $evaluationTemplate): JsonResponse
    {
        return (new EvaluationTemplateResource($this->templates->find(
            $request->user(),
            $evaluationTemplate,
        )))->response();
    }

    public function update(
        UpdateEvaluationTemplateRequest $request,
        EvaluationTemplate $evaluationTemplate,
    ): JsonResponse {
        return (new EvaluationTemplateResource($this->templates->update(
            $request->user(),
            $evaluationTemplate,
            $request->validated(),
        )))->response();
    }

    public function destroy(IndexEvaluationTemplateRequest $request, EvaluationTemplate $evaluationTemplate): Response
    {
        $this->templates->archive($request->user(), $evaluationTemplate);

        return response()->noContent();
    }

    public function archive(IndexEvaluationTemplateRequest $request, EvaluationTemplate $evaluationTemplate): Response
    {
        $this->templates->archive($request->user(), $evaluationTemplate);

        return response()->noContent();
    }

    public function assignServices(\Illuminate\Http\Request $request, EvaluationTemplate $evaluationTemplate): JsonResponse
    {
        $request->validate([
            'service_ids' => 'required|array',
            'service_ids.*' => 'integer|exists:services,id',
        ]);

        \App\Domain\Service\Models\Service::query()
            ->where('evaluation_template_id', $evaluationTemplate->id)
            ->whereNotIn('id', $request->service_ids)
            ->update(['evaluation_template_id' => null]);

        \App\Domain\Service\Models\Service::query()
            ->whereIn('id', $request->service_ids)
            ->update(['evaluation_template_id' => $evaluationTemplate->id]);

        return response()->json(['message' => 'Service assignments updated.']);
    }
}
