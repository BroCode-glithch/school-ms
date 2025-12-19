<?php

namespace Tests\Unit\Middleware;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use App\Models\User;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_allows_any_matching_role()
    {
        Route::middleware(\App\Http\Middleware\RoleMiddleware::class . ':teacher|school_admin')->get('/test-role', function () {
            return response()->json(['ok' => true]);
        });

        $t = User::create(['name' => 'TeacherA', 'email' => 'teachera@example.com', 'password' => bcrypt('secret')]);
        $t->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'teacher']));

        $this->actingAs($t)->getJson('/test-role')->assertOk();

        $s = User::create(['name' => 'AdminA', 'email' => 'admina@example.com', 'password' => bcrypt('secret')]);
        $s->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));

        $this->actingAs($s)->getJson('/test-role')->assertOk();

        $p = User::create(['name' => 'ParentA', 'email' => 'parenta@example.com', 'password' => bcrypt('secret')]);
        $p->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'parent']));

        $this->actingAs($p)->getJson('/test-role')->assertStatus(403);
    }

    public function test_middleware_allows_comma_separated_roles()
    {
        Route::middleware(\App\Http\Middleware\RoleMiddleware::class . ':teacher,school_admin')->get('/test-role-2', function () {
            return response()->json(['ok' => true]);
        });

        $t = User::create(['name' => 'TeacherB', 'email' => 'teacherb@example.com', 'password' => bcrypt('secret')]);
        $t->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'teacher']));

        $this->actingAs($t)->getJson('/test-role-2')->assertOk();
    }
}
