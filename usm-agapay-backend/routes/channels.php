<?php

use App\Domain\Ticket\Services\TicketService;
use App\Http\Middleware\CheckAccountStatus;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Broadcast;

Broadcast::routes(['middleware' => [
    'api', 'auth:sanctum', CheckAccountStatus::class,
    'session.active', 'throttle:api-general',
]]);

Broadcast::channel('App.Models.User.{id}', fn ($user, $id) => (int) $user->id === (int) $id);
Broadcast::channel('users.{id}', fn ($user, $id) => (int) $user->id === (int) $id);

Broadcast::channel('tickets.{ticket}', function ($user, string $ticket) {
    if (! $user->can('tickets.view') || ! $user->can('tickets.details')) {
        return false;
    }
    try {
        app(TicketService::class)->findVisible($user, $ticket);

        return true;
    } catch (ModelNotFoundException) {
        return false;
    }
});

Broadcast::channel('office.{officeId}', function ($user, $officeId) {
    return $user->can('arta.view') && ($user->isSystemAdmin()
        || $user->offices()->whereKey($officeId)->exists());
});
