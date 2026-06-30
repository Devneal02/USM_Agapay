<?php

namespace App\Http\Middleware;

use App\Domain\Ticket\Models\Ticket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EvaluationCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isClient()) {
            $pendingEvaluation = Ticket::query()
                ->where('client_id', $user->id)
                ->whereIn('status', ['resolved', 'waiting_for_evaluation'])
                ->whereDoesntHave('evaluation')
                ->exists();

            if ($pendingEvaluation) {
                throw new ConflictHttpException('Please complete your pending evaluation before creating a new ticket.');
            }
        }

        return $next($request);
    }
}
