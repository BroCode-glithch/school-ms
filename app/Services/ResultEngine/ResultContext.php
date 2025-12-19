<?php

namespace App\Services\ResultEngine;

use App\Models\Student;
use App\Models\Term;

class ResultContext
{
    public Student $student;
    public Term $term;
    public array $gradeScale; // array of ['min' => float, 'grade' => string, 'remark' => string]
    public array $weights; // ['ca1' => 20, 'ca2' => 20, 'exam' => 60]

    public function __construct(Student $student, Term $term, ?array $gradeScale = null, ?array $weights = null)
    {
        $this->student = $student;
        $this->term = $term;

        if ($gradeScale !== null) {
            $this->gradeScale = $gradeScale;
        }

        if ($weights !== null) {
            $this->weights = $weights;
        }

        if (($gradeScale !== null) || ($weights !== null)) {
            return;
        }

        // Resolve grade scale and components (weights) from student's school ruleset (single DB queries)
        $school = $student->class->school ?? null;
        if ($school && $school->ruleset_id) {
            $scales = \App\Models\GradeScale::where('ruleset_id', $school->ruleset_id)
                ->orderByDesc('min_percentage')
                ->get()
                ->map(function ($g) {
                    return ['min' => $g->min_percentage, 'grade' => $g->grade, 'remark' => $g->remark];
                })->toArray();

            $components = \App\Models\RulesetComponent::where('ruleset_id', $school->ruleset_id)
                ->get()
                ->mapWithKeys(function ($c) {
                    return [strtolower($c->component) => (float) $c->weight];
                })->toArray();

            if (!empty($scales)) {
                $this->gradeScale = $scales;
            }

            if (!empty($components)) {
                $this->weights = $components;
            }

            if (!empty($scales) || !empty($components)) {
                // At least one resolved from DB
                return;
            }
        }

        // Fallback to config by school type
        $type = $school->type ?? 'primary';
        $this->gradeScale = config("results.{$type}.grades");
        $this->weights = config("results.{$type}.components");
    }
}
