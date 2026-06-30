<?php

namespace App\Exceptions;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Base API exception conforming to RFC 7807 Problem Details.
 *
 * Renders as JSON with the standard problem-details keys:
 *   type, title, status, detail, instance
 * Plus a `message` alias for backward compatibility with the frontend.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc7807
 */
class ApiException extends RuntimeException implements Responsable
{
    protected string $type;
    protected string $title;
    protected int $status;
    protected string $detail;
    protected ?string $instance;
    protected array $extensions;

    public function __construct(
        string $detail = '',
        int $status = 500,
        string $title = 'Internal Server Error',
        string $type = 'about:blank',
        ?string $instance = null,
        array $extensions = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($detail, $status, $previous);

        $this->type = $type;
        $this->title = $title;
        $this->status = $status;
        $this->detail = $detail;
        $this->instance = $instance;
        $this->extensions = $extensions;
    }

    // ── Getters ────────────────────────────────────────────────────

    public function getType(): string    { return $this->type; }
    public function getTitle(): string  { return $this->title; }
    public function getStatus(): int     { return $this->status; }
    public function getDetail(): string  { return $this->detail; }
    public function getInstance(): ?string { return $this->instance; }
    public function getExtensions(): array { return $this->extensions; }

    // ── Responsable ────────────────────────────────────────────────

    public function toResponse($request): JsonResponse
    {
        return $this->render($request);
    }

    // ── Render ─────────────────────────────────────────────────────

    public function render(?\Illuminate\Http\Request $request = null): JsonResponse
    {
        $body = [
            'type'     => $this->type,
            'title'    => $this->title,
            'status'   => $this->status,
            'detail'   => $this->detail,
            'message'  => $this->detail,   // backward-compat for frontend
        ];

        if ($this->instance !== null) {
            $body['instance'] = $this->instance;
        }

        foreach ($this->extensions as $key => $value) {
            $body[$key] = $value;
        }

        return response()->json($body, $this->status, [
            'Content-Type' => 'application/problem+json',
        ]);
    }
}