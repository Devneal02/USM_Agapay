<?php

namespace App\Exceptions;

/**
 * 403 Forbidden — RFC 7807 Problem Details.
 */
class AuthorizationException extends ApiException
{
    public function __construct(
        string $detail = 'You do not have permission to perform this action.',
        ?string $instance = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            detail: $detail,
            status: 403,
            title: 'Forbidden',
            type: '/errors/forbidden',
            instance: $instance,
            previous: $previous,
        );
    }
}