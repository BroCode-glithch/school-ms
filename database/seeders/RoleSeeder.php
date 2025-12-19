<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = ['super_admin', 'school_admin', 'teacher', 'parent', 'student'];
            foreach ($roles as $roleName) {
                Role::firstOrCreate(['name' => $roleName]);
        }
    }
}
