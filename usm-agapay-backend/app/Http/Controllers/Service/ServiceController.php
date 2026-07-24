<?php

namespace App\Http\Controllers\Service;

use App\Domain\Service\Models\Service;
use App\Domain\Service\Services\ServiceCatalogService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Service\IndexServiceRequest;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Http\Resources\Service\ServiceResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ServiceController extends Controller
{
    use QueryFilterTrait;

    public function __construct(private readonly ServiceCatalogService $services)
    {
        $this->authorizeResource(Service::class, 'service');
    }

    public function index(IndexServiceRequest $request): JsonResponse
    {
        $paginator = $this->services->list(
            $request->user(),
            $request->validated(),
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator, ServiceResource::class);
    }

    public function available(Request $request): JsonResponse
    {
        $query = Service::query()
            ->with('office')
            ->where('active', true)
            ->whereHas('office', fn ($q) => $q->where('active', true))
            ->orderBy('name');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('office', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $services = $query->paginate((int) $request->integer('per_page', 50))->withQueryString();

        return response()->json([
            'data' => ServiceResource::collection($services->items()),
            'current_page' => $services->currentPage(),
            'last_page' => $services->lastPage(),
            'per_page' => $services->perPage(),
            'total' => $services->total(),
        ]);
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        return (new ServiceResource($this->services->create($request->user(), $request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Service $service): JsonResponse
    {
        return (new ServiceResource($this->services->find($service)))
            ->response();
    }

    public function update(UpdateServiceRequest $request, Service $service): JsonResponse
    {
        return (new ServiceResource($this->services->update($request->user(), $service, $request->validated())))
            ->response();
    }

    public function destroy(Request $request, Service $service): Response
    {
        $this->services->delete($request->user(), $service);

        return response()->noContent();
    }
}
