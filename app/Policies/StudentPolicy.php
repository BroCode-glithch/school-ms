<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class StudentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Super admin and school admin can list students
        return $user->hasRole('super_admin') || $user->hasRole('school_admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Student $student): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // School admins can view students in their school
        if ($user->hasRole('school_admin') && $user->school_id) {
            return $user->school_id === $student->class->school_id;
        }

        // Teachers can view students in their assigned classes
        if ($user->hasRole('teacher')) {
            return \App\Models\TeacherAssignment::where('teacher_id', $user->id)
                ->where('class_id', $student->class_id)
                ->exists();
        }

        // Parents can view linked students
        if ($user->hasRole('parent')) {
            return $user->students()->where('students.id', $student->id)->exists();
        }

        // Students can view themselves
        if ($user->hasRole('student')) {
            return $user->id === $student->user_id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('super_admin') || $user->hasRole('school_admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Student $student): bool
    {
        return $user->hasRole('super_admin') || ($user->hasRole('school_admin') && $user->school_id === $student->class->school_id);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Student $student): bool
    {
        return $user->hasRole('super_admin');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Student $student): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Student $student): bool
    {
        return false;
    }
}
