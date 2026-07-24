<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Legal\Models\LegalDocument;

class LegalDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('legal.view');
    }

    public function view(User $user, LegalDocument $document): bool
    {
        return $user->hasPermissionTo('legal.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('legal.create');
    }

    public function update(User $user, LegalDocument $document): bool
    {
        return $user->hasPermissionTo('legal.edit');
    }

    public function delete(User $user, LegalDocument $document): bool
    {
        return false;
    }

    public function publish(User $user, LegalDocument $document): bool
    {
        return $user->hasPermissionTo('legal.publish');
    }
}
