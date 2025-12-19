<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SchoolClassPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Super admins and school admins can list classes
        return $user->hasRole('super_admin') || $user->hasRole('school_admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SchoolClass $schoolClass): bool
    {
        // Super admins can view any class; school admins can view classes for their school
        if ($user->hasRole('super_admin') || ($user->hasRole('school_admin') && $user->school_id === $schoolClass->school_id)) {
            return true;
        }

        // Teachers can view their assigned classes
        if ($user->hasRole('teacher')) {
            return \App\Models\TeacherAssignment::where('teacher_id', $user->id)
                ->where('class_id', $schoolClass->id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only super_admin and school_admin can create classes
        return $user->hasRole('super_admin') || $user->hasRole('school_admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $user->hasRole('super_admin') || ($user->hasRole('school_admin') && $user->school_id === $schoolClass->school_id);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return $user->hasRole('super_admin') || ($user->hasRole('school_admin') && $user->school_id === $schoolClass->school_id);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, SchoolClass $schoolClass): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, SchoolClass $schoolClass): bool
    {
        return false;
    }
}
