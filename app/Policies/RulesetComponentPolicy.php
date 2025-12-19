<?php

namespace App\Policies;

use App\Models\RulesetComponent;
use App\Models\User;
use App\Models\School;

class RulesetComponentPolicy
{
    public function view(User $user, RulesetComponent $component): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($user->hasRole('school_admin') && $user->school_id) {
            return School::where('id', $user->school_id)->where('ruleset_id', $component->ruleset_id)->exists();
        }

        return false;
    }

    public function update(User $user, RulesetComponent $component): bool
    {
        return $this->view($user, $component) || $user->hasRole('super_admin');
    }

    public function delete(User $user, RulesetComponent $component): bool
    {
        return $user->hasRole('super_admin');
    }
}
