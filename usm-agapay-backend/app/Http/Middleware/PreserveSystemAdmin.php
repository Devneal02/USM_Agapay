<?php

namespace App\Http\Middleware;

use App\Domain\Auth\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PreserveSystemAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        return DB::transaction(function () use ($request, $next) {
            // Serialize concurrent user mutations, including bulk role changes.
            Role::where('name', 'system_admin')->where('guard_name', 'web')->lockForUpdate()->first();
            $hadAdmin = $this->hasAvailableAdmin();
            $response = $next($request);

            if ($hadAdmin && ! $this->hasAvailableAdmin()) {
                throw new ConflictHttpException('At least one active system administrator must remain.');
            }

            return $response;
        });
    }

    private function hasAvailableAdmin(): bool
    {
        // Warning accounts can sign in; suspended and disabled accounts cannot.
        return User::role('system_admin', 'web')->whereIn('status', ['active', 'warning'])->exists();
    }
}
