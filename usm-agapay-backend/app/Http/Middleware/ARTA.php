<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ARTA
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->isSuccessful() && $request->routeIs('tickets.show')) {
            $ticket = $response->getData(true)['data'] ?? null;
            if ($ticket && isset($ticket['arta_metric'])) {
                $response->setData(array_merge(
                    $response->getData(true),
                    ['arta' => $ticket['arta_metric']]
                ));
            }
        }

        return $response;
    }
}
