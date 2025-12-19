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

class ResultsDtoTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_result_dto_shape()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'DTO School', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);

        $user = \App\Models\User::create(['name' => 'DtoStu', 'email' => 'dto@example.com', 'password' => bcrypt('secret')]);
        $user->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'D1']);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 70]);

        $res = $this->actingAs($user)->getJson('/api/results/auto/student/' . $student->id)->assertStatus(200)->json();

        $this->assertArrayHasKey('student_id', $res);
        $this->assertArrayHasKey('term', $res);
        $this->assertArrayHasKey('subjects', $res);
        $this->assertIsArray($res['subjects']);
        $this->assertArrayHasKey('subject_name', $res['subjects'][0]);
        $this->assertArrayHasKey('total', $res['subjects'][0]);
    }

    public function test_class_result_dto_shape()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'DTO School 2', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);

        $admin = \App\Models\User::create(['name' => 'AdminDTO', 'email' => 'admindto@example.com', 'password' => bcrypt('secret')]);
        $admin->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));
        $admin->school_id = $school->id;
        $admin->save();

        $u = \App\Models\User::create(['name' => 'DtoStu2', 'email' => 'dto2@example.com', 'password' => bcrypt('secret')]);
        $u->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $s = Student::create(['user_id' => $u->id, 'class_id' => $class->id, 'admission_no' => 'D2']);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $s->id, 'assessment_id' => $a->id, 'score' => 88]);

        $res = $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id)->assertStatus(200)->json();

        $this->assertArrayHasKey('class_id', $res);
        $this->assertArrayHasKey('term', $res);
        $this->assertArrayHasKey('results', $res);
        $this->assertIsArray($res['results']);
        $this->assertArrayHasKey('student_id', $res['results'][0]);
        $this->assertArrayHasKey('subjects', $res['results'][0]);
    }
}
