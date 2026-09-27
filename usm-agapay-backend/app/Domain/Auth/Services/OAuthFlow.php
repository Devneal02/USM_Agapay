<?php

namespace App\Domain\Auth\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OAuthFlow
{
    public const COOKIE = 'agapay_oauth';

    public function binding(Request $request, string $cookie = self::COOKIE): string
    {
        return hash('sha256', (string) $request->cookie($cookie, ''));
    }

    /** Check browser possession and consume under a shared cache lock. */
    public function consume(string $key, Request $request): ?array
    {
        try {
            return Cache::lock('consume:'.$key, 10)->block(3, function () use ($key, $request) {
                $payload = Cache::get($key);
                // Each attempt has its own cookie so a second login tab cannot
                // overwrite the browser binding of a pending callback.
                $cookie = is_array($payload) ? ($payload['cookie'] ?? self::COOKIE) : self::COOKIE;
                if (! is_array($payload) || ! isset($payload['binding'])
                    || ! $request->cookie($cookie)
                    || ! hash_equals($payload['binding'], $this->binding($request, $cookie))) {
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
