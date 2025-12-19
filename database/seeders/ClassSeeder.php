<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\School;
use App\Models\SchoolClass as Classes;

class ClassSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $school = School::first();
        Classes::firstOrCreate([
            'school_id' => $school->id,
            'name' => 'Pry 3',
            'level' => 'Primary 3',
        ]);
    }
}
