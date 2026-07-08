<?php

namespace App\Http\Middleware;

use App\Domain\Ticket\Models\Ticket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated office_admin (or system_admin) has access
 * to the ticket's current office. Expects a {ticket} route parameter.
 */
class OfficeAccessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Users with offices.view bypass office-specific checks
        // (Gate::before already grants system_admin all permissions)
        if ($user->hasPermissionTo('offices.view')) {
            return $next($request);
        }

        $ticketId = $request->route('ticket');

        if ($ticketId) {
            $ticket = Ticket::find($ticketId);

            if (! $ticket) {
                return response()->json(['message' => 'Ticket not found.'], 404);
            }

            if (! $user->offices()->whereKey($ticket->current_office_id)->exists()) {
                return response()->json(['message' => 'You do not have access to this ticket\'s office.'], 403);
            }
        }

        return $next($request);
    }
}
