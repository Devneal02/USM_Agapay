<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->avatar_path
                ? \Illuminate\Support\Facades\Storage::url($this->avatar_path)
                : $this->google_avatar_url,


            'role' => $this->role,
            'status' => $this->status,
            'is_system_admin' => $this->is_system_admin,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'direct_permissions' => $this->when(
                $this->relationLoaded('directPermissions'),
                fn () => $this->directPermissions->pluck('name')->values()->all(),
            ),
            'offices' => $this->whenLoaded('offices', fn () => $this->offices->map(fn ($office) => [
                'id' => $office->id,
                'name' => $office->name,
                'code' => $office->code,
                'active' => $office->active,
            ])->values()),
            'has_active_ticket' => $this->when(
                isset($this->has_active_ticket),
                fn () => $this->has_active_ticket,
            ),
            'active_ticket_count' => $this->when(
                isset($this->active_ticket_count),
                fn () => $this->active_ticket_count,
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
