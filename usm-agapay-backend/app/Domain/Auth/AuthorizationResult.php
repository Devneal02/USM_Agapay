<?php

namespace App\Domain\Auth;

use Illuminate\Http\JsonResponse;

class AuthorizationResult
{
    public function __construct(
        public readonly bool $allowed,
        public readonly ?string $reason = null,
        public readonly array $context = [],
    ) {}

    public function toArray(): array
    {
        return [
            'allowed' => $this->allowed,
            'reason' => $this->reason,
            'context' => $this->context,
        ];
    }

    public function toResponse(): JsonResponse
    {
        return response()->json($this->toArray(), $this->allowed ? 200 : 403);
    }

    public static function allowed(array $context = []): static
    {
        return new static(true, null, $context);
    }

    public static function denied(string $reason, array $context = []): static
    {
        return new static(false, $reason, $context);
    }
}
