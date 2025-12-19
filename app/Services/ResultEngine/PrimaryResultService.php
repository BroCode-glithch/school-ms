<?php

namespace App\Services\ResultEngine;

use App\Models\Score;
use App\Models\Student;
use App\Models\Term;
use App\Models\TeacherAssignment;
use App\Models\SchoolClass;
use Illuminate\Support\Collection;
use App\Services\ResultEngine\Contracts\ResultEngineInterface;

class PrimaryResultService implements ResultEngineInterface
{
    /**
     * Compute the primary results for a student in a given term.
     * Returns an array containing per-subject totals and overall aggregates.
     *
     * @param Student $student
     * @param Term $term
     * @return array
     */
    public function compute(Student $student, Term $term): array
    {
        // Resolve grade scale once via ResultContext (no DB queries in loops)
        $context = new ResultContext($student, $term);
        $scale = $context->gradeScale;

        // Fetch scores for this student and include assessment -> classSubject -> subject
        $scores = Score::where('student_id', $student->id)
            ->with('assessment.classSubject.subject')
            ->get();

        $bySubject = [];

        // Use resolved weights (components) from context
        $weights = $context->weights ?? config('results.primary.components');

        foreach ($scores as $score) {
            $assessment = $score->assessment;
            if (! $assessment || ! $assessment->classSubject || ! $assessment->classSubject->subject) {
                continue;
            }

            $subject = $assessment->classSubject->subject;
            $sid = $subject->id;

            // Normalize assessment type to component key, e.g. CA1 -> ca1
            $component = strtolower(preg_replace('/[^a-z0-9]/i', '', $assessment->type));

            if (! isset($bySubject[$sid])) {
                $bySubject[$sid] = [
                    'subject_id' => $sid,
                    'subject_name' => $subject->name,
                    'components' => [],
                ];
            }

            if (! isset($bySubject[$sid]['components'][$component])) {
                $bySubject[$sid]['components'][$component] = ['raw' => 0.0, 'max' => 0.0];
            }

            $bySubject[$sid]['components'][$component]['raw'] += (float) $score->score;
            $bySubject[$sid]['components'][$component]['max'] += (float) $assessment->max_score;
        }

        $subjects = [];
        $overallPercentageSum = 0;

        foreach ($bySubject as $sid => $vals) {
            $componentData = $vals['components'];

            // Determine present components (have max > 0)
            $present = array_filter($componentData, function ($c) {
                return ($c['max'] > 0);
            });

            // Sum weights for present components
            $sumWeightsPresent = 0.0;
            foreach (array_keys($present) as $compKey) {
                $sumWeightsPresent += ($weights[$compKey] ?? 0);
            }

            $percentage = 0.0;

            if ($sumWeightsPresent > 0) {
                foreach ($present as $compKey => $cvals) {
                    $w = ($weights[$compKey] ?? 0);
                    // normalized weight relative to present components -> percentages that sum to 100
                    $normalizedWeight = ($w / $sumWeightsPresent) * 100.0;

                    $contribution = 0.0;
                    if ($cvals['max'] > 0) {
                        $contribution = ($cvals['raw'] / $cvals['max']) * $normalizedWeight;
                    }

                    $percentage += $contribution;
                }
            }

            $grade = $this->gradeFromScore($percentage, $scale);

            $total = array_sum(array_column($componentData, 'raw'));

            $subjects[] = [
                'subject_id' => $sid,
                'subject_name' => $vals['subject_name'],
                'components' => $componentData,
                'total' => $total,
                'percentage' => round($percentage, 2),
                'grade' => $grade['grade'],
                'remark' => $grade['remark'],
            ];

            $overallPercentageSum += $percentage;
        }

        $count = count($subjects);
        $averagePercentage = $count ? ($overallPercentageSum / $count) : 0;
        $overallGrade = $this->gradeFromScore($averagePercentage, $scale);
        return [
            'student_id' => $student->id,
            'term' => $term->name,
            'subjects' => $subjects,
            'total_raw' => array_sum(array_column($subjects, 'total')),
            'average_percentage' => round($averagePercentage, 2),
            'grade' => $overallGrade['grade'],
            'remark' => $overallGrade['remark'],
        ];
    }

    /**
     * Map a numeric score to a letter grade and remark.
     * This is a default primary grading scale; consider moving to config later.
     *
     * @param float|int $score
     * @return array
     */
    protected function gradeFromScore($score, array $scale = null)
    {
        if ($scale === null) {
            $scale = config('results.primary.grades', [
                ['min' => 70, 'grade' => 'A', 'remark' => 'Excellent'],
                ['min' => 60, 'grade' => 'B', 'remark' => 'Very Good'],
                ['min' => 50, 'grade' => 'C', 'remark' => 'Good'],
                ['min' => 45, 'grade' => 'D', 'remark' => 'Pass'],
                ['min' => 0,  'grade' => 'F', 'remark' => 'Fail'],
            ]);
        }

        foreach ($scale as $row) {
            if ($score >= $row['min']) {
                return ['grade' => $row['grade'], 'remark' => $row['remark']];
            }
        }

        return ['grade' => 'F', 'remark' => 'Fail'];
    }
}
