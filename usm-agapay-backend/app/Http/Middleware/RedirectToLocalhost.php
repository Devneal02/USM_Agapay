<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToLocalhost
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // If they access via 127.0.0.1, redirect to localhost
        if ($request->getHost() === '127.0.0.1') {
            $url = str_replace('127.0.0.1', 'localhost', $request->fullUrl());
            return redirect($url);
        }

        return $next($request);
    }
}
