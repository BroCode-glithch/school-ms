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
use App\Models\Score;
use App\Services\ResultEngine\SecondaryResultService;
use App\Models\Assessment;

class SecondaryResultServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_compute_returns_expected_gpa_and_credits()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);
        $school = School::create(['name' => 'Test School', 'type' => 'secondary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'SS1', 'level' => 10]);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics', 'credit_unit' => 3]);
        $eng = Subject::create(['school_id' => $school->id, 'name' => 'English', 'credit_unit' => 2]);

        $user = \App\Models\User::create(['name' => 'Test Student', 'email' => 'student1@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'S200']);

        // Create class_subjects and assessments (CA1=10, CA2=10, EXAM=80)
        $mathCs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $engCs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $eng->id, 'teacher_id' => null]);

        $mathAssess1 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA1', 'max_score' => 10]);
        $mathAssess2 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA2', 'max_score' => 10]);
        $mathAssess3 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'EXAM', 'max_score' => 80]);

        $engAssess1 = Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'CA1', 'max_score' => 10]);
        $engAssess2 = Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'CA2', 'max_score' => 10]);
        $engAssess3 = Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'EXAM', 'max_score' => 80]);

        // Mathematics: perfect scores (10,10,80) -> weighted 100% -> grade A (point 5)
        Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess1->id, 'score' => 10]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess2->id, 'score' => 10]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess3->id, 'score' => 80]);

        // English: moderate scores (8,7,50) -> calculate weighted percentage
        Score::create(['student_id' => $student->id, 'assessment_id' => $engAssess1->id, 'score' => 8]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $engAssess2->id, 'score' => 7]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $engAssess3->id, 'score' => 50]);

        $service = new SecondaryResultService();
        $result = $service->compute($student, $term);

        $this->assertEquals($student->id, $result['student_id']);
        $this->assertEquals('Term 1', $result['term']);

        $this->assertEquals(5, $result['total_credits']);
        $this->assertEquals(5, $result['credits_earned']);

        // GPA: (5*3 + 4*2) / 5 = (15+8)/5 = 4.6
        $this->assertEquals(4.6, $result['gpa']);
        $this->assertTrue($result['pass']);

        $mathResult = collect($result['subjects'])->firstWhere('subject_name', 'Mathematics');
        $this->assertEquals(100, $mathResult['total']);
        $this->assertEquals(100.00, $mathResult['weighted_percentage']);
        $this->assertEquals('A', $mathResult['grade']);
        $this->assertEquals(3, $mathResult['credit_unit']);

        $engResult = collect($result['subjects'])->firstWhere('subject_name', 'English');
        $this->assertEquals(65, $engResult['total']);
        $this->assertEquals(67.5, $engResult['weighted_percentage']);
        $this->assertEquals('B', $engResult['grade']);
        $this->assertEquals(2, $engResult['credit_unit']);
    }

    public function test_failing_subject_causes_fail_and_partial_credits()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'Test School', 'type' => 'secondary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'SS2', 'level' => 10]);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics', 'credit_unit' => 3]);
        $eng = Subject::create(['school_id' => $school->id, 'name' => 'English', 'credit_unit' => 2]);

        $user = \App\Models\User::create(['name' => 'Test Student', 'email' => 'student2@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'S201']);

        $mathCs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $engCs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $eng->id, 'teacher_id' => null]);

        $m1 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA1', 'max_score' => 10]);
        $m2 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA2', 'max_score' => 10]);
        $m3 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'EXAM', 'max_score' => 80]);

        $e1 = Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'CA1', 'max_score' => 10]);
        $e2 = Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'CA2', 'max_score' => 10]);
        $e3 = Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'EXAM', 'max_score' => 80]);

        // Math failing (0,0,10) -> low percentage -> F
        Score::create(['student_id' => $student->id, 'assessment_id' => $m1->id, 'score' => 0]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $m2->id, 'score' => 0]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $m3->id, 'score' => 10]);

        // English passing
        Score::create(['student_id' => $student->id, 'assessment_id' => $e1->id, 'score' => 8]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $e2->id, 'score' => 7]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $e3->id, 'score' => 50]);

        $service = new SecondaryResultService();
        $result = $service->compute($student, $term);

        $this->assertEquals(5, $result['total_credits']);
        // Credits earned only English (2)
        $this->assertEquals(2, $result['credits_earned']);
        $this->assertFalse($result['pass']);

        $mathResult = collect($result['subjects'])->firstWhere('subject_name', 'Mathematics');
        $this->assertEquals('F', $mathResult['grade']);
        $this->assertEquals(0, $mathResult['grade_point']);
    }
}
