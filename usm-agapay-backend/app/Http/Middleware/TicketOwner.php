<?php

namespace App\Http\Middleware;

use App\Domain\Ticket\Models\Ticket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TicketOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ticketId = $request->route('ticket');

        if ($user && $ticketId && $user->isClient()) {
            $ticket = Ticket::query()->whereKey($ticketId)->first();
            if ($ticket && (int) $ticket->client_id !== (int) $user->id) {
                throw new AccessDeniedHttpException('You do not own this ticket.');
            }
        }

        return $next($request);
    }
}
