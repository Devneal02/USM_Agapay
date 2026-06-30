<?php

namespace App\Http\Middleware;

use App\Domain\Ticket\Models\Ticket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SingleActiveTicket
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isClient()) {
            $hasActive = Ticket::query()
                ->where('client_id', $user->id)
                ->whereIn('status', ['submitted', 'open', 'in_progress', 'resolved', 'waiting_for_evaluation'])
                ->exists();

            if ($hasActive) {
                throw new ConflictHttpException('You already have an active ticket.');
            }
        }

        return $next($request);
    }
}
