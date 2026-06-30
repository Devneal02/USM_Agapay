<?php

namespace App\Logging;

use Illuminate\Log\Logger as LaravelLogger;
use Monolog\LogRecord;

class EnrichContextTap
{
    /**
     * Fields that must never appear in log output.
     */
    private const SENSITIVE_FIELDS = ['password', 'token', 'secret'];

    /**
     * Customize the logger: push a processor that enriches every log
     * record with request context and strips sensitive data.
     */
    public function __invoke(LaravelLogger $logger): void
    {
        $logger->getLogger()->pushProcessor(function (LogRecord $record): LogRecord {
            // Skip enrichment in testing environment
            if (app()->environment('testing')) {
                return $record;
            }

            $context = array_merge(
                $record->context,
                $this->requestContext()
            );

            $context = $this->stripSensitiveFields($context);

            return $record->with(context: $context);
        });
    }

    /**
     * Gather request-scoped context: user ID, IP, route.
     */
    private function requestContext(): array
    {
        try {
            $request = request();

            return [
                'user_id' => optional(auth()->user())->getAuthIdentifier(),
                'ip' => $request->ip(),
                'route' => $request->route()?->getName() ?? $request->path(),
            ];
        } catch (\Throwable $e) {
            // Request context unavailable (e.g. CLI)
            return [];
        }
    }

    /**
     * Recursively remove sensitive keys from the context array.
     */
    private function stripSensitiveFields(array $data): array
    {
        foreach (self::SENSITIVE_FIELDS as $field) {
            unset($data[$field]);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->stripSensitiveFields($value);
            }
        }

        return $data;
    }
}