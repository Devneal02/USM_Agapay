<?php

namespace App\Exceptions;

/**
 * 429 Too Many Requests — RFC 7807 Problem Details.
 */
class RateLimitException extends ApiException
{
    public function __construct(
        string $detail = 'Too many requests. Please try again later.',
        ?string $instance = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            detail: $detail,
            status: 429,
            title: 'Too Many Requests',
            type: '/errors/rate-limit',
            instance: $instance,
            previous: $previous,
        );
    }
}