<?php

namespace App\Exceptions;

/**
 * 404 Not Found — RFC 7807 Problem Details.
 */
class NotFoundException extends ApiException
{
    public function __construct(
        string $detail = 'The requested resource was not found.',
        ?string $instance = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            detail: $detail,
            status: 404,
            title: 'Not Found',
            type: 'about:blank',
            instance: $instance,
            previous: $previous,
        );
    }
}