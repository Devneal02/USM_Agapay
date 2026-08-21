<?php

namespace App\Http\Resources\Ticket;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'created_at' => $this->created_at?->toISOString(),
            'delivered_at' => $this->delivered_at?->toISOString(),
            'seen_at' => $this->seen_at?->toISOString(),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'role' => $this->user->role,
                'avatar_url' => $this->user->avatar_path
                    ? \Illuminate\Support\Facades\Storage::url($this->user->avatar_path)
                    : $this->user->google_avatar_url,
            ]),
        ];
    }
}
