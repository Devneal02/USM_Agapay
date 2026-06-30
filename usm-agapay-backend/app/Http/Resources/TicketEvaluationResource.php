<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketEvaluationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'client_id' => $this->client_id,
            'template_id' => $this->template_id,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'client' => new UserResource($this->whenLoaded('client')),
            'template' => new EvaluationTemplateResource($this->whenLoaded('template')),
            'responses' => $this->whenLoaded('responses', function () {
                return $this->responses->map(function ($response) {
                    return [
                        'id' => $response->id,
                        'question_id' => $response->question_id,
                        'answer_value' => $response->answer_value,
                        // Automatically decode JSON values for multi_select or multiple_choice if possible
                        'answer_parsed' => $this->parseAnswer($response->answer_value),
                    ];
                });
            }),
            'ticket' => new \App\Http\Resources\Ticket\TicketResource($this->whenLoaded('ticket')),
        ];
    }

    private function parseAnswer(?string $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $decoded = json_decode($value, true);
        return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : $value;
    }
}
