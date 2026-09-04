<?php

namespace App\Http\Controllers;

use App\Domain\Feature\Services\FeatureService;
use Illuminate\Http\JsonResponse;

/**
 * FeatureCatalogController
 *
 * Exposes the minimal feature catalog (key, status, maintenance message) to
 * any authenticated user so the frontend can hide disabled entries from the
 * navigation and surface a maintenance notice instead of a page.
 */
class FeatureCatalogController extends Controller
{
    public function __construct(
        private readonly FeatureService $featureService,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->featureService->publicCatalog()->map(fn ($feature) => [
                'key' => $feature->key,
                'name' => $feature->name,
                'group' => $feature->group,
                'status' => $feature->status,
                'maintenance_message' => $feature->maintenance_message,
            ]),
        ]);
    }
}