<?php

use App\Domain\Ticket\Models\Ticket;
use Illuminate\Support\Facades\Broadcast;

Broadcast::routes(['middleware' => ['api', 'auth:sanctum']]);

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('users.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('tickets.{ticket}', function ($user, string $ticket) {
    $ticket = Ticket::query()->find($ticket);

    if (! $ticket) {
        return false;
    }

    if ($user->isSystemAdmin()) {
        return true;
    }

    if ($user->isClient()) {
        return (int) $ticket->client_id === (int) $user->id;
    }

    if ($user->isServiceStaff() || $user->isOfficeAdmin()) {
        return $user->offices()->whereKey($ticket->current_office_id)->exists();
    }

    return false;
});

Broadcast::channel('office.{officeId}', function ($user, $officeId) {
    if ($user->isSystemAdmin()) {
        return true;
    }

    if ($user->isServiceStaff() || $user->isOfficeAdmin()) {
        return $user->offices()->whereKey($officeId)->exists();
    }

    return false;
});
