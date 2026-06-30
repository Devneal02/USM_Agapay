<?php

namespace App\Http\Controllers\Office;

use App\Domain\Office\Models\Office;
use App\Domain\Office\Services\OfficeCatalogService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Office\IndexOfficeRequest;
use App\Http\Requests\Office\StoreOfficeRequest;
use App\Http\Requests\Office\UpdateOfficeRequest;
use App\Http\Resources\Office\OfficeResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class OfficeController extends Controller
{
    use QueryFilterTrait;

    public function __construct(private readonly OfficeCatalogService $offices)
    {
        $this->authorizeResource(Office::class, 'office');
    }

    public function index(IndexOfficeRequest $request): JsonResponse
    {
        $paginator = $this->offices->list(
            $request->validated(),
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator, OfficeResource::class);
    }

    public function store(StoreOfficeRequest $request): JsonResponse
    {
        return (new OfficeResource($this->offices->create($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Office $office): JsonResponse
    {
        return (new OfficeResource($this->offices->find($office)))
            ->response();
    }

    public function update(UpdateOfficeRequest $request, Office $office): JsonResponse
    {
        return (new OfficeResource($this->offices->update($request->user(), $office, $request->validated())))
            ->response();
    }

    public function destroy(Office $office): Response
    {
        $this->offices->delete($office);

        return response()->noContent();
    }
}
