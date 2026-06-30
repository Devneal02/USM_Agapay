<?php

namespace App\Http\Controllers\Office;

use App\Domain\Office\Models\Office;
use App\Domain\Office\Services\OfficeCatalogService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Office\OfficeScheduleResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OfficeScheduleController extends Controller
{
    public function __construct(private readonly OfficeCatalogService $offices) {}

    /**
     * GET /offices/{office}/schedules
     */
    public function index(Request $request, Office $office): JsonResponse
    {
        $this->ensureCanManageOffice($request->user(), $office);

        return response()->json([
            'data' => OfficeScheduleResource::collection(
                $office->schedules()->orderBy('day_of_week')->get()
            )->resolve($request),
        ]);
    }

    /**
     * PUT /offices/{office}/schedules
     */
    public function update(Request $request, Office $office): JsonResponse
    {
        $this->ensureCanManageOffice($request->user(), $office);

        $validator = Validator::make($request->all(), [
            'schedules' => ['required', 'array', 'max:7'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'schedules.*.open_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.close_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.is_closed' => ['sometimes', 'boolean'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            foreach ((array) $request->input('schedules', []) as $index => $schedule) {
                $isClosed = filter_var($schedule['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($isClosed) {
                    continue;
                }

                if (empty($schedule['open_time'])) {
                    $validator->errors()->add("schedules.{$index}.open_time", 'Open time is required unless the office is closed.');
                }

                if (empty($schedule['close_time'])) {
                    $validator->errors()->add("schedules.{$index}.close_time", 'Close time is required unless the office is closed.');
                }

                if (! empty($schedule['open_time']) && ! empty($schedule['close_time']) && $schedule['open_time'] >= $schedule['close_time']) {
                    $validator->errors()->add("schedules.{$index}.close_time", 'Close time must be later than open time.');
                }
            }
        });

        $validator->validate();

        // Reuse the existing office update which handles schedule syncing
        $updatedOffice = $this->offices->update(
            $request->user(),
            $office,
            ['schedules' => $validator->validated()['schedules']],
        );

        return response()->json([
            'data' => OfficeScheduleResource::collection(
                $updatedOffice->schedules()->orderBy('day_of_week')->get()
            )->resolve($request),
        ]);
    }

    private function ensureCanManageOffice(\App\Domain\Auth\Models\User $actor, Office $office): void
    {
        if (! $actor->canManageOffice($office)) {
            throw new AuthorizationException('You are not allowed to manage this office.');
        }
    }
}
