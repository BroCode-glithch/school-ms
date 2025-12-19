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
use App\Services\ResultEngine\PrimaryResultService;

class PrimaryResultServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_compute_returns_expected_subject_totals_and_overall_grade()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'Test School', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'Primary 1', 'level' => 1]);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics']);
        $eng = Subject::create(['school_id' => $school->id, 'name' => 'English']);

        $user = \App\Models\User::create(['name' => 'Test Student', 'email' => 'student1@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'S100']);

        // Create class_subjects and assessments (CA1=10, CA2=10, EXAM=80 => total max 100)
        $mathCs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $engCs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $eng->id, 'teacher_id' => null]);

        $mathAssess1 = \App\Models\Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA1', 'max_score' => 10]);
        $mathAssess2 = \App\Models\Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA2', 'max_score' => 10]);
        $mathAssess3 = \App\Models\Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'EXAM', 'max_score' => 80]);

        $engAssess1 = \App\Models\Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'CA1', 'max_score' => 10]);
        $engAssess2 = \App\Models\Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'CA2', 'max_score' => 10]);
        $engAssess3 = \App\Models\Assessment::create(['class_subject_id' => $engCs->id, 'type' => 'EXAM', 'max_score' => 80]);

        // Mathematics: 10 + 10 + 60 = 80 (out of 100 => 80%)
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess1->id, 'score' => 10]);
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess2->id, 'score' => 10]);
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess3->id, 'score' => 60]);

        // English: 8 + 7 + 50 = 65 (out of 100 => 65%)
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $engAssess1->id, 'score' => 8]);
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $engAssess2->id, 'score' => 7]);
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $engAssess3->id, 'score' => 50]);

        $service = new PrimaryResultService();
        $result = $service->compute($student, $term);

        $this->assertEquals($student->id, $result['student_id']);
        $this->assertEquals('Term 1', $result['term']);
        $this->assertCount(2, $result['subjects']);

        $mathResult = collect($result['subjects'])->firstWhere('subject_name', 'Mathematics');
        $this->assertEquals(80, $mathResult['total']);
        $this->assertEquals(85.00, $mathResult['percentage']);
        $this->assertEquals('A', $mathResult['grade']);

        $engResult = collect($result['subjects'])->firstWhere('subject_name', 'English');
        $this->assertEquals(65, $engResult['total']);
        $this->assertEquals(67.50, $engResult['percentage']);
        $this->assertEquals('B', $engResult['grade']);

        $this->assertEquals(145, $result['total_raw']);
        $this->assertEquals(76.25, $result['average_percentage']);
        $this->assertEquals('A', $result['grade']);
    }
}
