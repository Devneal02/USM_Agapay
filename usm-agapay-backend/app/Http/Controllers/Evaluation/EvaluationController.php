<?php

namespace App\Http\Controllers\Evaluation;

use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Evaluation\Services\EvaluationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluation\StoreEvaluationRequest;
use App\Http\Resources\EvaluationTemplateResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EvaluationController extends Controller
{
    public function __construct(private readonly EvaluationService $evaluations)
    {
        $this->authorizeResource(TicketEvaluation::class, 'id');
    }

    public function index(Request $request): JsonResponse
    {
        $query = TicketEvaluation::query()
            ->with(['client', 'template', 'ticket.service'])
            ->orderByDesc('submitted_at');

        if ($request->filled('template_id')) {
            $query->where('template_id', $request->integer('template_id'));
        }

        if ($request->filled('service_id')) {
            $query->whereHas('ticket', function ($q) use ($request) {
                $q->where('service_id', $request->integer('service_id'));
            });
        }

        if ($request->filled('office_id')) {
            $query->whereHas('ticket', function ($q) use ($request) {
                $q->where('current_office_id', $request->integer('office_id'));
            });
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $paginator = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => \App\Http\Resources\TicketEvaluationResource::collection($paginator),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        ]);
    }

    public function templateForTicket(Request $request, string $ticket): JsonResponse
    {
        return (new EvaluationTemplateResource($this->evaluations->templateForTicket(
            $request->user(),
            $ticket,
        )))->response();
    }

    public function store(StoreEvaluationRequest $request): JsonResponse
    {
        $evaluation = $this->evaluations->submit(
            $request->user(),
            $request->validated('ticket_id'),
            $request->validated('answers'),
        );

        return response()->json([
            'data' => [
                'id' => $evaluation->id,
                'ticket_id' => $evaluation->ticket_id,
                'template_id' => $evaluation->template_id,
                'submitted_at' => $evaluation->submitted_at?->toISOString(),
            ],
        ], 201);
    }

    public function submitForTicket(StoreEvaluationRequest $request, string $ticket): JsonResponse
    {
        $evaluation = $this->evaluations->submit(
            $request->user(),
            $ticket,
            $request->validated('answers'),
        );

        return response()->json([
            'data' => [
                'id' => $evaluation->id,
                'ticket_id' => $evaluation->ticket_id,
                'template_id' => $evaluation->template_id,
                'submitted_at' => $evaluation->submitted_at?->toISOString(),
            ],
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $evaluation = TicketEvaluation::query()
            ->with(['client', 'template.questions', 'ticket.service', 'responses'])
            ->findOrFail($id);

        return (new \App\Http\Resources\TicketEvaluationResource($evaluation))->response();
    }
}
