<?php

namespace App\Http\Resources\Office;

use App\Http\Resources\Service\ServiceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfficeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'active' => $this->active,
            'performance_score' => $this->performance_score,
            'flag_count' => $this->flag_count,
            'services_count' => $this->when($this->hasAttribute('services_count'), fn () => (int) $this->services_count),
            'staff_count' => $this->when($this->hasAttribute('staff_count'), fn () => (int) $this->staff_count),
            'schedules' => OfficeScheduleResource::collection($this->whenLoaded('schedules')),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function hasAttribute(string $attribute): bool
    {
        return array_key_exists($attribute, $this->resource->getAttributes());
    }
}
