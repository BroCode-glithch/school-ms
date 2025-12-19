<?php

namespace Tests\Unit\Policies;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Ruleset;
use App\Models\School;

class RulesetPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_update_ruleset()
    {
        $super = User::create(['name' => 'SupX', 'email' => 'supx@example.com', 'password' => bcrypt('secret')]);
        $super->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'super_admin']));

        $ruleset = Ruleset::create(['name' => 'R1', 'level' => 'primary']);

        $this->assertTrue(\Gate::forUser($super)->allows('update', $ruleset));
    }

    public function test_school_admin_can_update_their_ruleset()
    {
        $admin = User::create(['name' => 'AdminY', 'email' => 'adminy@example.com', 'password' => bcrypt('secret')]);
        $admin->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));

        $ruleset = Ruleset::create(['name' => 'R1', 'level' => 'primary']);
        $school = School::create(['name' => 'S1', 'type' => 'primary', 'ruleset_id' => $ruleset->id]);

        $admin->school_id = $school->id;
        $admin->save();

        $this->assertTrue(\Gate::forUser($admin)->allows('update', $ruleset));
    }

    public function test_school_admin_cannot_update_other_ruleset()
    {
        $admin = User::create(['name' => 'AdminZ', 'email' => 'adminz@example.com', 'password' => bcrypt('secret')]);
        $admin->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));

        $ruleset = Ruleset::create(['name' => 'R1', 'level' => 'primary']);
        $otherRuleset = Ruleset::create(['name' => 'R2', 'level' => 'primary']);
        $school = School::create(['name' => 'S1', 'type' => 'primary', 'ruleset_id' => $otherRuleset->id]);

        $admin->school_id = $school->id;
        $admin->save();

        $this->assertFalse(\Gate::forUser($admin)->allows('update', $ruleset));
    }
}
