<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Student;

class ParentStudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $parent = User::whereHas('roles', fn($q) => $q->where('name','parent'))->first();
        $student = Student::first();

        $parent->students()->syncWithoutDetaching([$student->id]);
    }
}
