<?php

namespace App\Exceptions;

/**
 * 500 Internal Server Error — RFC 7807 Problem Details.
 */
class ServerException extends ApiException
{
    public function __construct(
        string $detail = 'An unexpected error occurred. Please try again later.',
        ?string $instance = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            detail: $detail,
            status: 500,
            title: 'Internal Server Error',
            type: 'about:blank',
            instance: $instance,
            previous: $previous,
        );
    }
}