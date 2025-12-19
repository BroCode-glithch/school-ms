<?php

namespace App\Policies;

use App\Models\Score;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ScorePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Score $score): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // School admin can view scores for their school
        if ($user->hasRole('school_admin') && $user->school_id) {
            return $user->school_id === $score->assessment->classSubject->class->school_id;
        }

        // Teachers can view scores for classes/subjects they are assigned to
        if ($user->hasRole('teacher')) {
            $teacherId = $user->id;
            $cs = $score->assessment->classSubject;
            if ($cs && ($cs->teacher_id == $teacherId)) {
                return true;
            }
            // Also check teacher assignments
            return \App\Models\TeacherAssignment::where('teacher_id', $teacherId)
                ->where('class_id', $cs->class_id)
                ->where('subject_id', $cs->subject_id)
                ->exists();
        }

        // Parents can view scores for their linked students
        if ($user->hasRole('parent')) {
            return $user->students()->where('students.id', $score->student_id)->exists();
        }

        // Students can view their own scores
        if ($user->hasRole('student')) {
            $student = $user->students()->firstWhere('students.id', $score->student_id);
            return (bool) $student;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only super_admin, school_admin, and teachers (for their classes) can create scores
        return $user->hasRole('super_admin') || $user->hasRole('school_admin') || $user->hasRole('teacher');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Score $score): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($user->hasRole('school_admin') && $user->school_id) {
            return $user->school_id === $score->assessment->classSubject->class->school_id;
        }

        if ($user->hasRole('teacher')) {
            $teacherId = $user->id;
            $cs = $score->assessment->classSubject;
            if ($cs && ($cs->teacher_id == $teacherId)) {
                return true;
            }
            return \App\Models\TeacherAssignment::where('teacher_id', $teacherId)
                ->where('class_id', $cs->class_id)
                ->where('subject_id', $cs->subject_id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Score $score): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Score $score): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Score $score): bool
    {
        return false;
    }
}
