<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\SchoolClass as Classes;
use App\Models\Student;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $studentUser = User::whereHas('roles', fn($q) => $q->where('name', 'student'))->first();
        $class = Classes::first();

        Student::firstOrCreate([
            'user_id' => $studentUser->id,
            'class_id' => $class->id,
            'admission_no' => 'P3001'
        ]);
    }
}
