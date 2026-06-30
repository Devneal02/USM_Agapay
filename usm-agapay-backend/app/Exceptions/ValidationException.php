<?php

namespace App\Exceptions;

/**
 * 422 Validation Error — RFC 7807 Problem Details.
 *
 * Carries field-level errors in an `errors` extension member
 * matching Laravel's default validation error shape.
 */
class ValidationException extends ApiException
{
    /** @var array<string, string[]> */
    protected array $fieldErrors;

    /**
     * @param  array<string, string[]>  $fieldErrors  e.g. ['email' => ['The email field is required.']]
     * @param  string  $detail  Human-readable summary
     */
    public function __construct(
        array $fieldErrors,
        string $detail = 'The given data was invalid.',
        ?string $instance = null,
        ?\Throwable $previous = null,
    ) {
        $this->fieldErrors = $fieldErrors;

        parent::__construct(
            detail: $detail,
            status: 422,
            title: 'Validation Error',
            type: '/errors/validation',
            instance: $instance,
            extensions: ['errors' => $fieldErrors],
            previous: $previous,
        );
    }

    public function getFieldErrors(): array
    {
        return $this->fieldErrors;
    }
}