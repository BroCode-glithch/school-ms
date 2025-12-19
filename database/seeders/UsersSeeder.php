<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\School;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $school = School::first();

        // Super Admin
        $superAdmin = User::firstOrCreate([
            'email' => 'superadmin@daildew.com'
        ], [
            'name' => 'Super Admin',
            'password' => Hash::make('password123'),
            'school_id' => null
        ]);
        $superAdmin->roles()->sync([Role::where('name','super_admin')->first()->id]);

        // Teacher
        $teacher = User::firstOrCreate([
            'email' => 'teacher@daildew.com'
        ], [
            'name' => 'Jane Teacher',
            'password' => Hash::make('password123'),
            'school_id' => $school->id
        ]);
        $teacher->roles()->sync([Role::where('name','teacher')->first()->id]);

        // Parent
        $parent = User::firstOrCreate([
            'email' => 'parent@daildew.com'
        ], [
            'name' => 'John Parent',
            'password' => Hash::make('password123'),
            'school_id' => $school->id
        ]);
        $parent->roles()->sync([Role::where('name','parent')->first()->id]);

        // Student
        $studentUser = User::firstOrCreate([
            'email' => 'student@daildew.com'
        ], [
            'name' => 'Peter Student',
            'password' => Hash::make('password123'),
            'school_id' => $school->id
        ]);
        $studentUser->roles()->sync([Role::where('name','student')->first()->id]);
    }
}
