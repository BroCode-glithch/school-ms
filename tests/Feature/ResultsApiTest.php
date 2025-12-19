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
use App\Models\User;

class ResultsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_fetch_own_results()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'S1', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);

        $user = User::create(['name' => 'Stu', 'email' => 'stu@example.com', 'password' => bcrypt('secret')]);
        $user->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $sub = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $sub->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 80]);

        $this->actingAs($user)->getJson('/api/results/auto/student/' . $student->id)
            ->assertStatus(200)
            ->assertJsonFragment(['student_id' => $student->id]);
    }

    public function test_parent_can_fetch_linked_student_results()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'S2', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);

        $studentUser = User::create(['name' => 'Stu2', 'email' => 'stu2@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S2']);

        $parent = User::create(['name' => 'Parent', 'email' => 'parent@example.com', 'password' => bcrypt('secret')]);
        $parent->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'parent']));
        $parent->students()->attach($student->id);

        $sub = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $sub->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 50]);

        $this->actingAs($parent)->getJson('/api/results/auto/student/' . $student->id)
            ->assertStatus(200)
            ->assertJsonFragment(['student_id' => $student->id]);
    }

    public function test_teacher_cannot_fetch_other_class_results()
    {
        $school = School::create(['name' => 'S3', 'type' => 'primary']);
        $class1 = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);
        $class2 = SchoolClass::create(['school_id' => $school->id, 'name' => 'C2', 'level' => 'primary']);

        $teacher = User::create(['name' => 'T1', 'email' => 't1@example.com', 'password' => bcrypt('secret')]);
        $teacher->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'teacher']));

        // assign teacher only to class1
        \App\Models\TeacherAssignment::create(['teacher_id' => $teacher->id, 'class_id' => $class1->id, 'subject_id' => null]);

        $this->actingAs($teacher)->getJson('/api/results/auto/class/' . $class2->id)
            ->assertStatus(403);
    }

    public function test_school_admin_can_fetch_class_results()
    {
        $school = School::create(['name' => 'S4', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret')]);
        $admin->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));
        $admin->school_id = $school->id;
        $admin->save();

        $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id)
            ->assertStatus(200)
            ->assertJsonStructure(['class_id', 'term', 'results']);
    }
}
