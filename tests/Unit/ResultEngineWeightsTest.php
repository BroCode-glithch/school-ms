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
use App\Models\RulesetComponent;
use App\Models\Score;
use App\Services\ResultEngine\PrimaryResultService;

class ResultEngineWeightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_weights_affect_final_grade()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        // Create two rulesets with different component weights
        $r1 = Ruleset::create(['name' => 'Balanced Primary', 'level' => 'primary']);
        GradeScale::create(['ruleset_id' => $r1->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        GradeScale::create(['ruleset_id' => $r1->id, 'min_percentage' => 60, 'grade' => 'B', 'remark' => 'Very Good']);
        RulesetComponent::create(['ruleset_id' => $r1->id, 'component' => 'ca1', 'weight' => 20]);
        RulesetComponent::create(['ruleset_id' => $r1->id, 'component' => 'ca2', 'weight' => 20]);
        RulesetComponent::create(['ruleset_id' => $r1->id, 'component' => 'exam', 'weight' => 60]);

        $r2 = Ruleset::create(['name' => 'Exam-Heavy Primary', 'level' => 'primary']);
        GradeScale::create(['ruleset_id' => $r2->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        GradeScale::create(['ruleset_id' => $r2->id, 'min_percentage' => 60, 'grade' => 'B', 'remark' => 'Very Good']);
        RulesetComponent::create(['ruleset_id' => $r2->id, 'component' => 'ca1', 'weight' => 5]);
        RulesetComponent::create(['ruleset_id' => $r2->id, 'component' => 'ca2', 'weight' => 5]);
        RulesetComponent::create(['ruleset_id' => $r2->id, 'component' => 'exam', 'weight' => 90]);

        // Schools
        $school1 = School::create(['name' => 'School Balanced', 'type' => 'primary', 'ruleset_id' => $r1->id]);
        $school2 = School::create(['name' => 'School ExamHeavy', 'type' => 'primary', 'ruleset_id' => $r2->id]);

        $class1 = SchoolClass::create(['school_id' => $school1->id, 'name' => 'P1', 'level' => 1]);
        $class2 = SchoolClass::create(['school_id' => $school2->id, 'name' => 'P1', 'level' => 1]);

        $math1 = Subject::create(['school_id' => $school1->id, 'name' => 'Mathematics']);
        $math2 = Subject::create(['school_id' => $school2->id, 'name' => 'Mathematics']);

        $u1 = \App\Models\User::create(['name' => 'S1', 'email' => 's1w@example.com', 'password' => bcrypt('secret')]);
        $u2 = \App\Models\User::create(['name' => 'S2', 'email' => 's2w@example.com', 'password' => bcrypt('secret')]);

        $student1 = Student::create(['user_id' => $u1->id, 'class_id' => $class1->id, 'admission_no' => 'S1']);
        $student2 = Student::create(['user_id' => $u2->id, 'class_id' => $class2->id, 'admission_no' => 'S2']);

        // Assessments: CA1 (10), CA2 (10), EXAM (80)
        $cs1 = \App\Models\ClassSubject::create(['class_id' => $class1->id, 'subject_id' => $math1->id, 'teacher_id' => null]);
        $cs2 = \App\Models\ClassSubject::create(['class_id' => $class2->id, 'subject_id' => $math2->id, 'teacher_id' => null]);

        $a1 = Assessment::create(['class_subject_id' => $cs1->id, 'type' => 'CA1', 'max_score' => 10]);
        $a2 = Assessment::create(['class_subject_id' => $cs1->id, 'type' => 'CA2', 'max_score' => 10]);
        $a3 = Assessment::create(['class_subject_id' => $cs1->id, 'type' => 'EXAM', 'max_score' => 80]);

        $b1 = Assessment::create(['class_subject_id' => $cs2->id, 'type' => 'CA1', 'max_score' => 10]);
        $b2 = Assessment::create(['class_subject_id' => $cs2->id, 'type' => 'CA2', 'max_score' => 10]);
        $b3 = Assessment::create(['class_subject_id' => $cs2->id, 'type' => 'EXAM', 'max_score' => 80]);

        // Scores: CA1=10, CA2=10, EXAM=50
        Score::create(['student_id' => $student1->id, 'assessment_id' => $a1->id, 'score' => 10]);
        Score::create(['student_id' => $student1->id, 'assessment_id' => $a2->id, 'score' => 10]);
        Score::create(['student_id' => $student1->id, 'assessment_id' => $a3->id, 'score' => 50]);

        Score::create(['student_id' => $student2->id, 'assessment_id' => $b1->id, 'score' => 10]);
        Score::create(['student_id' => $student2->id, 'assessment_id' => $b2->id, 'score' => 10]);
        Score::create(['student_id' => $student2->id, 'assessment_id' => $b3->id, 'score' => 50]);

        $service = new PrimaryResultService();

        $res1 = $service->compute($student1, $term);
        $res2 = $service->compute($student2, $term);

        $mathRes1 = collect($res1['subjects'])->firstWhere('subject_name', 'Mathematics');
        $mathRes2 = collect($res2['subjects'])->firstWhere('subject_name', 'Mathematics');

        $this->assertEquals('A', $mathRes1['grade']);
        $this->assertEquals('B', $mathRes2['grade']);
    }

    public function test_missing_component_falls_back_and_normalizes()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $r = Ruleset::create(['name' => 'Partial Components', 'level' => 'primary']);
        GradeScale::create(['ruleset_id' => $r->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        GradeScale::create(['ruleset_id' => $r->id, 'min_percentage' => 60, 'grade' => 'B', 'remark' => 'Very Good']);
        RulesetComponent::create(['ruleset_id' => $r->id, 'component' => 'ca1', 'weight' => 20]);
        // ca2 intentionally missing
        RulesetComponent::create(['ruleset_id' => $r->id, 'component' => 'exam', 'weight' => 60]);

        $school = School::create(['name' => 'Partial School', 'type' => 'primary', 'ruleset_id' => $r->id]);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'P1', 'level' => 1]);
        $math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics']);

        $u = \App\Models\User::create(['name' => 'S3', 'email' => 's3@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $u->id, 'class_id' => $class->id, 'admission_no' => 'S3']);

        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a1 = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'CA1', 'max_score' => 10]);
        $a3 = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 80]);

        // Scores: CA1=10, EXAM=50
        Score::create(['student_id' => $student->id, 'assessment_id' => $a1->id, 'score' => 10]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $a3->id, 'score' => 50]);

        $service = new PrimaryResultService();
        $res = $service->compute($student, $term);

        $mathRes = collect($res['subjects'])->firstWhere('subject_name', 'Mathematics');

        // Present components: ca1 and exam -> normalized weights ca1=20/(20+60)=25, exam=75
        // CA1 contribution = 1 * 25 = 25
        // EXAM contribution = (50/80)*75 = 46.875 => total ~71.88 -> Grade A
        $this->assertEquals(71.88, $mathRes['percentage']);
        $this->assertEquals('A', $mathRes['grade']);
    }

    public function test_total_weight_normalizes_if_not_100()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $r = Ruleset::create(['name' => 'SmallSum', 'level' => 'primary']);
        GradeScale::create(['ruleset_id' => $r->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        GradeScale::create(['ruleset_id' => $r->id, 'min_percentage' => 60, 'grade' => 'B', 'remark' => 'Very Good']);
        // Sum is 30
        RulesetComponent::create(['ruleset_id' => $r->id, 'component' => 'ca1', 'weight' => 10]);
        RulesetComponent::create(['ruleset_id' => $r->id, 'component' => 'ca2', 'weight' => 10]);
        RulesetComponent::create(['ruleset_id' => $r->id, 'component' => 'exam', 'weight' => 10]);

        $school = School::create(['name' => 'Normalize School', 'type' => 'primary', 'ruleset_id' => $r->id]);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'P1', 'level' => 1]);
        $math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics']);

        $u = \App\Models\User::create(['name' => 'S4', 'email' => 's4@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $u->id, 'class_id' => $class->id, 'admission_no' => 'S4']);

        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a1 = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'CA1', 'max_score' => 10]);
        $a2 = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'CA2', 'max_score' => 10]);
        $a3 = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 80]);

        // Scores: CA1=10, CA2=10, EXAM=50
        Score::create(['student_id' => $student->id, 'assessment_id' => $a1->id, 'score' => 10]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $a2->id, 'score' => 10]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $a3->id, 'score' => 50]);

        $service = new PrimaryResultService();
        $res = $service->compute($student, $term);

        $mathRes = collect($res['subjects'])->firstWhere('subject_name', 'Mathematics');

        // Normalized weights: each = (10/30)*100 = 33.3333
        // CA1 contribution = 1 * 33.3333 = 33.3333
        // CA2 contribution = 1 * 33.3333 = 33.3333
        // EXAM contribution = (50/80) * 33.3333 = 20.8333
        // Total = 87.5 -> Grade A
        $this->assertEquals(87.5, round($mathRes['percentage'], 2));
        $this->assertEquals('A', $mathRes['grade']);
    }
}
