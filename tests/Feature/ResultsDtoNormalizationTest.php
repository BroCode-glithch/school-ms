<?php

namespace Tests\Feature;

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

class ResultsDtoNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_primary_result_percentage_is_formatted()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'DTO Norm Primary', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'P1', 'level' => 'primary']);

        $user = \App\Models\User::create(['name' => 'Norm', 'email' => 'norm@example.com', 'password' => bcrypt('secret')]);
        $user->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'N1']);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 75]);

        $res = $this->actingAs($user)->getJson('/api/results/auto/student/' . $student->id)->assertStatus(200)->json();

        $this->assertStringEndsWith('%', $res['subjects'][0]['percentage']);
        $this->assertEquals('75%', $res['subjects'][0]['percentage']);
        $this->assertStringEndsWith('%', $res['average_percentage']);
    }

    public function test_secondary_result_includes_gpa_and_credits_and_formats()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $ruleset = \App\Models\Ruleset::create(['name' => 'SecRules', 'level' => 'secondary']);
        $school = School::create(['name' => 'SecSchool', 'type' => 'secondary', 'ruleset_id' => $ruleset->id]);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'S1', 'level' => 'secondary']);

        $sub = Subject::create(['school_id' => $school->id, 'name' => 'Chemistry', 'credit_unit' => 2]);

        $u = \App\Models\User::create(['name' => 'SecStu', 'email' => 'sec@example.com', 'password' => bcrypt('secret')]);
        $u->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $s = Student::create(['user_id' => $u->id, 'class_id' => $class->id, 'admission_no' => 'S200']);

        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $sub->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $s->id, 'assessment_id' => $a->id, 'score' => 80]);

        // Add ruleset component and grade scale mapping
        \App\Models\RulesetComponent::create(['ruleset_id' => $ruleset->id, 'component' => 'exam', 'weight' => 100]);
        \App\Models\GradeScale::create(['ruleset_id' => $ruleset->id, 'min_percentage' => 70, 'grade' => 'A', 'remark' => 'Excellent']);
        config()->set('results.secondary.grade_points', ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1, 'F' => 0]);

        $res = $this->actingAs($u)->getJson('/api/results/auto/student/' . $s->id)->assertStatus(200)->json();

        $this->assertArrayHasKey('gpa', $res);
        $this->assertIsNumeric($res['gpa']);
        $this->assertEquals(4.0, (float) $res['gpa']);

        $this->assertArrayHasKey('subjects', $res);
        $this->assertArrayHasKey('grade_point', $res['subjects'][0]);
        $this->assertEquals(4.0, (float) $res['subjects'][0]['grade_point']);
        $this->assertEquals(2, $res['subjects'][0]['credit_unit']);
        $this->assertStringEndsWith('%', $res['subjects'][0]['weighted_percentage']);
    }
}
