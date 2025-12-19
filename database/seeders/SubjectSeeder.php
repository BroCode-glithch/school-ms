<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\School;
use App\Models\Subject;

class SubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $school = School::first();

        // Example subjects for Primary school
        $subjects = [
            'English',
            'Mathematics',
            'Basic Science',
            'Social Studies',
            'Music',
            'Physical Education'
        ];

        foreach ($subjects as $subjectName) {
            Subject::firstOrCreate([
                'school_id' => $school->id,
                'name' => $subjectName
            ]);
        }
    }
}
