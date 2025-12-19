<?php

namespace Tests\Unit\Policies;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\Assessment;
use App\Models\ClassSubject;
use App\Models\Score;
use App\Models\Subject;

class ScorePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_update_own_score()
    {
        $teacher = User::create(['name' => 'TeacherT', 'email' => 'teachert@example.com', 'password' => bcrypt('secret')]);
        $teacher->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'teacher']));

        $school = School::create(['name' => 'School S', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'Stud1', 'email' => 'stud1@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $subject = Subject::create(['name' => 'Math', 'school_id' => $school->id]);
        $cs = ClassSubject::create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);

        $score = Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 50]);

        $this->assertTrue(\Gate::forUser($teacher)->allows('update', $score));
    }

    public function test_teacher_cannot_update_other_score()
    {
        $teacher = User::create(['name' => 'TeacherT2', 'email' => 'teachert2@example.com', 'password' => bcrypt('secret')]);
        $teacher->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'teacher']));

        $other = User::create(['name' => 'OtherTeacher', 'email' => 'otherteacher@example.com', 'password' => bcrypt('secret')]);
        $other->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'teacher']));

        $school = School::create(['name' => 'School S', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'Stud2', 'email' => 'stud2@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $subject = Subject::create(['name' => 'Math', 'school_id' => $school->id]);
        $cs = ClassSubject::create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $other->id]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);

        $score = Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 50]);

        $this->assertFalse(\Gate::forUser($teacher)->allows('update', $score));
    }

    public function test_parent_can_view_child_score()
    {
        $parent = User::create(['name' => 'ParentP', 'email' => 'parentp@example.com', 'password' => bcrypt('secret')]);
        $parent->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'parent']));

        $school = School::create(['name' => 'School P', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'Stud3', 'email' => 'stud3@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);
        $parent->students()->attach($student->id);

        $subject = Subject::create(['name' => 'Math', 'school_id' => $school->id]);
        $cs = ClassSubject::create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        $score = Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 50]);

        $this->assertTrue(\Gate::forUser($parent)->allows('view', $score));
    }
}
