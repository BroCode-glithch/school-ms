<?php

namespace App\Services\ResultEngine;

use App\Models\Score;
use App\Models\Student;
use App\Models\Term;
use App\Models\TeacherAssignment;
use App\Models\SchoolClass;
use Illuminate\Support\Collection;

use App\Services\ResultEngine\Contracts\ResultEngineInterface;

class SecondaryResultService implements ResultEngineInterface
{
    /**
     * Compute secondary results (GPA/credits) for a student in a given term.
     * Returns per-subject totals and the overall GPA and credit aggregates.
     *
     * @param Student $student
     * @param Term $term
     * @return array
     */
    public function compute(Student $student, Term $term): array
    {
        $context = new ResultContext($student, $term);
        $scale = $context->gradeScale;
        $weights = $context->weights ?? config('results.secondary.components');
        $gradePointsMap = config('results.secondary.grade_points', []);
        $minPassGrade = config('results.secondary.min_pass_grade', 'E');
        $minPassPoint = $gradePointsMap[$minPassGrade] ?? 1;

        // Fetch scores for this student with relationships
        $scores = Score::where('student_id', $student->id)
            ->with('assessment.classSubject.subject')
            ->get();

        $bySubject = [];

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
                    'credit_unit' => $subject->credit_unit ?? config('results.secondary.default_credit_unit', 1),
                ];
            }

            if (! isset($bySubject[$sid]['components'][$component])) {
                $bySubject[$sid]['components'][$component] = ['raw' => 0.0, 'max' => 0.0];
            }

            $bySubject[$sid]['components'][$component]['raw'] += (float) $score->score;
            $bySubject[$sid]['components'][$component]['max'] += (float) $assessment->max_score;
        }

        $subjects = [];
        $totalCredits = 0;
        $creditsEarned = 0;
        $weightedPointSum = 0.0; // sum(grade_point * credit_unit)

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

            $weightedPercentage = 0.0;
            if ($sumWeightsPresent > 0) {
                foreach ($present as $compKey => $cvals) {
                    $w = ($weights[$compKey] ?? 0);
                    $normalizedWeight = ($w / $sumWeightsPresent) * 100.0;

                    if ($cvals['max'] > 0) {
                        $contribution = ($cvals['raw'] / $cvals['max']) * $normalizedWeight;
                    } else {
                        $contribution = 0.0;
                    }

                    $weightedPercentage += $contribution;
                }
            }

            $totalRaw = array_sum(array_column($componentData, 'raw'));

            $grade = $this->gradeFromScore($weightedPercentage, $scale);
            $gradeLetter = $grade['grade'];
            $gradePoint = $gradePointsMap[$gradeLetter] ?? 0;

            $creditUnit = (int) ($vals['credit_unit'] ?? config('results.secondary.default_credit_unit', 1));

            $subjects[] = [
                'subject_id' => $sid,
                'subject_name' => $vals['subject_name'],
                'components' => $componentData,
                'total' => $totalRaw,
                'weighted_percentage' => round($weightedPercentage, 2),
                'grade' => $gradeLetter,
                'remark' => $grade['remark'],
                'credit_unit' => $creditUnit,
                'grade_point' => $gradePoint,
            ];

            $totalCredits += $creditUnit;
            if ($gradePoint >= $minPassPoint) {
                $creditsEarned += $creditUnit;
            }

            $weightedPointSum += ($gradePoint * $creditUnit);
        }

        $gpa = ($totalCredits > 0) ? round($weightedPointSum / $totalCredits, 2) : 0.0;
        $pass = ($totalCredits > 0) ? ($creditsEarned === $totalCredits) : true;

        return [
            'student_id' => $student->id,
            'term' => $term->name,
            'subjects' => $subjects,
            'total_credits' => $totalCredits,
            'credits_earned' => $creditsEarned,
            'gpa' => $gpa,
            'pass' => $pass,
        ];
    }

    protected function gradeFromScore($score, array $scale = null)
    {
        if ($scale === null) {
            $scale = config('results.secondary.grades', [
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
