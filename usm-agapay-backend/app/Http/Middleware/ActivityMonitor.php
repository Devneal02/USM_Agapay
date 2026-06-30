<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ActivityMonitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if ($user) {
            Cache::put(
                'user.last_active.' . $user->id,
                now(),
                now()->addMinutes(5)
            );
        }

        return $response;
    }
}
