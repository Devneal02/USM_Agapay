<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuditLog
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $duration = (int) round((microtime(true) - $start) * 1000);

        if ($request->isMethod('POST') || $request->isMethod('PUT') || $request->isMethod('PATCH') || $request->isMethod('DELETE')) {
            Log::channel('audit')->info('API Request', [
                'method' => $request->method(),
                'path' => $request->path(),
                'user_id' => $request->user()?->id,
                'status' => $response->getStatusCode(),
                'duration_ms' => $duration,
            ]);
        }

        return $response;
    }
}
