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
use App\Models\Assessment;
use App\Services\ResultEngine\PrimaryResultService;

class ResultEngineConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_primary_service_reads_grading_from_config()
    {
        // Set a custom grading scale where only >=85 is A otherwise F
        config()->set('results.primary.grades', [
            ['min' => 85, 'grade' => 'A', 'remark' => 'Top'],
            ['min' => 0, 'grade' => 'F', 'remark' => 'Fail'],
        ]);

        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'Test School', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'Primary 1', 'level' => 1]);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics']);

        $user = \App\Models\User::create(['name' => 'Test Student', 'email' => 'student2@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'S101']);

        $mathCs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);

        $mathAssess1 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA1', 'max_score' => 10]);
        $mathAssess2 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'CA2', 'max_score' => 10]);
        $mathAssess3 = Assessment::create(['class_subject_id' => $mathCs->id, 'type' => 'EXAM', 'max_score' => 80]);

        // Total = 80 -> percentage 80% which should map to F under custom scale
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess1->id, 'score' => 10]);
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess2->id, 'score' => 10]);
        \App\Models\Score::create(['student_id' => $student->id, 'assessment_id' => $mathAssess3->id, 'score' => 60]);

        $service = new PrimaryResultService();
        $result = $service->compute($student, $term);

        $mathResult = collect($result['subjects'])->firstWhere('subject_name', 'Mathematics');
        $this->assertEquals('A', $mathResult['grade']);
        $this->assertEquals('Top', $mathResult['remark']);
    }
}
