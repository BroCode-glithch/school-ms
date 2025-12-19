<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\AcademicSession;
use App\Models\Term;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Student;
use App\Models\Assessment;
use App\Models\Ruleset;
use App\Models\GradeScale;
use App\Models\Score;
use App\Services\ResultEngine\PrimaryResultService;

class ResultEngineRulesetTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_specific_ruleset_changes_grades()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        // Create two rulesets with different thresholds
        $r1 = Ruleset::create(['name' => 'Default Primary', 'level' => 'primary']);
        GradeScale::create(['ruleset_id' => $r1->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        GradeScale::create(['ruleset_id' => $r1->id, 'min_percentage' => 0, 'grade' => 'F', 'remark' => 'Fail']);

        $r2 = Ruleset::create(['name' => 'Strict Primary', 'level' => 'primary']);
        GradeScale::create(['ruleset_id' => $r2->id, 'min_percentage' => 85, 'grade' => 'A', 'remark' => 'Top']);
        GradeScale::create(['ruleset_id' => $r2->id, 'min_percentage' => 0, 'grade' => 'F', 'remark' => 'Fail']);

        // School 1 will use r1, school 2 uses r2
        $school1 = School::create(['name' => 'School One', 'type' => 'primary', 'ruleset_id' => $r1->id]);
        $school2 = School::create(['name' => 'School Two', 'type' => 'primary', 'ruleset_id' => $r2->id]);

        $class1 = SchoolClass::create(['school_id' => $school1->id, 'name' => 'P1', 'level' => 1]);
        $class2 = SchoolClass::create(['school_id' => $school2->id, 'name' => 'P1', 'level' => 1]);

        $math1 = Subject::create(['school_id' => $school1->id, 'name' => 'Mathematics']);
        $math2 = Subject::create(['school_id' => $school2->id, 'name' => 'Mathematics']);

        $u1 = \App\Models\User::create(['name' => 'S1', 'email' => 's1@example.com', 'password' => bcrypt('secret')]);
        $u2 = \App\Models\User::create(['name' => 'S2', 'email' => 's2@example.com', 'password' => bcrypt('secret')]);

        $student1 = Student::create(['user_id' => $u1->id, 'class_id' => $class1->id, 'admission_no' => 'S1']);
        $student2 = Student::create(['user_id' => $u2->id, 'class_id' => $class2->id, 'admission_no' => 'S2']);

        // Set up assessments for both
        $cs1 = \App\Models\ClassSubject::create(['class_id' => $class1->id, 'subject_id' => $math1->id, 'teacher_id' => null]);
        $cs2 = \App\Models\ClassSubject::create(['class_id' => $class2->id, 'subject_id' => $math2->id, 'teacher_id' => null]);

        $a1 = Assessment::create(['class_subject_id' => $cs1->id, 'type' => 'EXAM', 'max_score' => 100]);
        $a2 = Assessment::create(['class_subject_id' => $cs2->id, 'type' => 'EXAM', 'max_score' => 100]);

        // Both students score 80
        Score::create(['student_id' => $student1->id, 'assessment_id' => $a1->id, 'score' => 80]);
        Score::create(['student_id' => $student2->id, 'assessment_id' => $a2->id, 'score' => 80]);

        $service = new PrimaryResultService();

        $res1 = $service->compute($student1, $term);
        $res2 = $service->compute($student2, $term);

        $mathRes1 = collect($res1['subjects'])->firstWhere('subject_name', 'Mathematics');
        $mathRes2 = collect($res2['subjects'])->firstWhere('subject_name', 'Mathematics');

        // School 1: 80% => A (>=70)
        $this->assertEquals('A', $mathRes1['grade']);

        // School 2: 80% => F under strict (>=85 required)
        $this->assertEquals('F', $mathRes2['grade']);
    }
}
