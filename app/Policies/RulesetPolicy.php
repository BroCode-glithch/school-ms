<?php

namespace App\Policies;

use App\Models\Ruleset;
use App\Models\User;
use App\Models\School;

class RulesetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function view(User $user, Ruleset $ruleset): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($user->hasRole('school_admin') && $user->school_id) {
            return School::where('id', $user->school_id)->where('ruleset_id', $ruleset->id)->exists();
        }

        return false;
    }

    public function update(User $user, Ruleset $ruleset): bool
    {
        return $this->view($user, $ruleset) || $user->hasRole('super_admin');
    }

    public function delete(User $user, Ruleset $ruleset): bool
    {
        return $user->hasRole('super_admin');
    }
}
