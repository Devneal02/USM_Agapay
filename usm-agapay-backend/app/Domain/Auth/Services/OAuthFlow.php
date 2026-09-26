<?php

namespace App\Domain\Auth\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OAuthFlow
{
    public const COOKIE = 'agapay_oauth';

    public function binding(Request $request): string
    {
        return hash('sha256', (string) $request->cookie(self::COOKIE, ''));
    }

    /** Check browser possession and consume under a shared cache lock. */
    public function consume(string $key, Request $request): ?array
    {
        if (! $request->cookie(self::COOKIE)) {
            return null;
        }

        try {
            return Cache::lock('consume:'.$key, 10)->block(3, function () use ($key, $request) {
                $payload = Cache::get($key);
                if (! is_array($payload) || ! isset($payload['binding'])
                    || ! hash_equals($payload['binding'], $this->binding($request))) {
                    return null;
                }
                Cache::forget($key);

                return $payload;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }
}
