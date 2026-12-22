<?php

namespace App\Services;

use App\Models\CollectionCase;
use App\Models\User;

class CollectionAccess
{
    public function allows(User $user, CollectionCase $case): bool
    {
        if ($user->role === 'manager') return true;
        if ($user->role === 'supervisor') {
            return $case->assigned_to === $user->id
                || $case->supervisor_id === $user->id
                || $case->assignee?->supervisor_id === $user->id;
        }
        return $case->assigned_to === $user->id;
    }
}
