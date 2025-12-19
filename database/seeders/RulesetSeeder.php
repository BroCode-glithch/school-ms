<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Ruleset;
use App\Models\GradeScale;

class RulesetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Primary default
        $primary = Ruleset::firstOrCreate(['name' => 'Primary Default', 'level' => 'primary']);

        GradeScale::firstOrCreate(['ruleset_id' => $primary->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        GradeScale::firstOrCreate(['ruleset_id' => $primary->id, 'min_percentage' => 60, 'grade' => 'B', 'remark' => 'Very Good']);
        GradeScale::firstOrCreate(['ruleset_id' => $primary->id, 'min_percentage' => 50, 'grade' => 'C', 'remark' => 'Good']);
        GradeScale::firstOrCreate(['ruleset_id' => $primary->id, 'min_percentage' => 45, 'grade' => 'D', 'remark' => 'Pass']);
        GradeScale::firstOrCreate(['ruleset_id' => $primary->id, 'min_percentage' => 0,  'grade' => 'F', 'remark' => 'Fail']);

        // Default components for primary (ca1, ca2, exam) weights: 20, 20, 60
        \App\Models\RulesetComponent::firstOrCreate(['ruleset_id' => $primary->id, 'component' => 'ca1', 'weight' => 20]);
        \App\Models\RulesetComponent::firstOrCreate(['ruleset_id' => $primary->id, 'component' => 'ca2', 'weight' => 20]);
        \App\Models\RulesetComponent::firstOrCreate(['ruleset_id' => $primary->id, 'component' => 'exam', 'weight' => 60]);

        // Secondary default
        $secondary = Ruleset::firstOrCreate(['name' => 'Secondary Default', 'level' => 'secondary']);

        GradeScale::firstOrCreate(['ruleset_id' => $secondary->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        GradeScale::firstOrCreate(['ruleset_id' => $secondary->id, 'min_percentage' => 60, 'grade' => 'B', 'remark' => 'Very Good']);
        GradeScale::firstOrCreate(['ruleset_id' => $secondary->id, 'min_percentage' => 50, 'grade' => 'C', 'remark' => 'Good']);
        GradeScale::firstOrCreate(['ruleset_id' => $secondary->id, 'min_percentage' => 45, 'grade' => 'D', 'remark' => 'Pass']);
        GradeScale::firstOrCreate(['ruleset_id' => $secondary->id, 'min_percentage' => 0,  'grade' => 'F', 'remark' => 'Fail']);

        // Default components for secondary (ca1, ca2, exam) weights: 15, 15, 70
        \App\Models\RulesetComponent::firstOrCreate(['ruleset_id' => $secondary->id, 'component' => 'ca1', 'weight' => 15]);
        \App\Models\RulesetComponent::firstOrCreate(['ruleset_id' => $secondary->id, 'component' => 'ca2', 'weight' => 15]);
        \App\Models\RulesetComponent::firstOrCreate(['ruleset_id' => $secondary->id, 'component' => 'exam', 'weight' => 70]);
    }
}
