<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\SchoolClass as Classes;
use App\Models\Subject;
use App\Models\TeacherAssignment;

class TeacherAssignmentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first teacher and first class
        $teacher = User::whereHas('roles', fn($q) => $q->where('name', 'teacher'))->first();
        $class = Classes::first();

        // Get all subjects of the school
        $subjects = Subject::all();

        foreach ($subjects as $subject) {
            TeacherAssignment::firstOrCreate([
                'teacher_id' => $teacher->id,
                'class_id' => $class->id,
                'subject_id' => $subject->id
            ]);
        }
    }
}
