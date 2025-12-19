<?php

namespace Tests\Unit\Policies;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeacherAssignment;

class StudentPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_any_student()
    {
        $super = User::create(['name' => 'Super', 'email' => 'super@example.com', 'password' => bcrypt('secret')]);
        $super->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'super_admin']));

        $school = School::create(['name' => 'S', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'StudA', 'email' => 'studa@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $this->assertTrue(\Gate::forUser($super)->allows('view', $student));
    }

    public function test_school_admin_can_view_students_in_their_school()
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret')]);
        $admin->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));

        $school = School::create(['name' => 'School A', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'StudB', 'email' => 'studb@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $admin->school_id = $school->id;
        $admin->save();

        $this->assertTrue(\Gate::forUser($admin)->allows('view', $student));
    }

    public function test_teacher_can_view_students_in_their_assigned_class()
    {
        $teacher = User::create(['name' => 'Teacher', 'email' => 'teacher@example.com', 'password' => bcrypt('secret')]);
        $teacher->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'teacher']));

        $school = School::create(['name' => 'School T', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'StudC', 'email' => 'studc@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        TeacherAssignment::create(['teacher_id' => $teacher->id, 'class_id' => $class->id, 'subject_id' => null]);

        $this->assertTrue(\Gate::forUser($teacher)->allows('view', $student));
    }

    public function test_parent_can_view_linked_student()
    {
        $parent = User::create(['name' => 'Parent', 'email' => 'parent@example.com', 'password' => bcrypt('secret')]);
        $parent->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'parent']));

        $school = School::create(['name' => 'School P', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'StudD', 'email' => 'studd@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $parent->students()->attach($student->id);

        $this->assertTrue(\Gate::forUser($parent)->allows('view', $student));
    }

    public function test_other_user_cannot_view_student()
    {
        $user = User::create(['name' => 'Other', 'email' => 'other@example.com', 'password' => bcrypt('secret')]);

        $school = School::create(['name' => 'School X', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 1]);
        $studentUser = User::create(['name' => 'StudE', 'email' => 'stude@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $studentUser->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $this->assertFalse(\Gate::forUser($user)->allows('view', $student));
    }
}
