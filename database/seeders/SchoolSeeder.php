<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\School;

class SchoolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $school = School::firstOrCreate([
            'name' => 'DailDew Primary School',
            'type' => 'primary'
        ]);

        // If rulesets exist, attach the default primary ruleset
        $primaryRuleset = \App\Models\Ruleset::where('level', 'primary')->first();
        if ($primaryRuleset) {
            $school->ruleset_id = $primaryRuleset->id;
            $school->save();
        }
    }
}
