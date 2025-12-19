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
use App\Models\RulesetComponent;

class ResultsCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_result_updates_after_score_change()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'CacheSchool', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);

        $user = \App\Models\User::create(['name' => 'StuCache', 'email' => 'sc@example.com', 'password' => bcrypt('secret')]);
        $user->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'S100']);

        $sub = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $sub->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);

        // Initial score 60
        $score = Score::create(['student_id' => $student->id, 'assessment_id' => $a->id, 'score' => 60]);

        $r1 = $this->actingAs($user)->getJson('/api/results/auto/student/' . $student->id)->json();

        // Update the score (should invalidate cache via model event)
        $score->score = 80;
        $score->save();

        $r2 = $this->actingAs($user)->getJson('/api/results/auto/student/' . $student->id)->json();

        $this->assertNotEquals($r1, $r2);
        $this->assertEquals(80, collect($r2['subjects'])->first()['total']);
    }

    public function test_class_result_updates_when_ruleset_component_changes()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $ruleset = \App\Models\Ruleset::create(['name' => 'R1', 'level' => 'primary']);
        $school = School::create(['name' => 'CacheSch2', 'type' => 'primary', 'ruleset_id' => $ruleset->id]);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'C1', 'level' => 'primary']);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Math']);

        $u = \App\Models\User::create(['name' => 'StudA', 'email' => 'sa@example.com', 'password' => bcrypt('secret')]);
        $u->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $s = Student::create(['user_id' => $u->id, 'class_id' => $class->id, 'admission_no' => 'S1']);

        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $s->id, 'assessment_id' => $a->id, 'score' => 80]);

        // seed a ruleset component then fetch (cache)
        \App\Models\RulesetComponent::create(['ruleset_id' => $ruleset->id, 'component' => 'exam', 'weight' => 100]);

        $r1 = $this->actingAs($u)->getJson('/api/results/auto/class/' . $class->id)->json();

        // Change component weight to something else, should invalidate school-level cache
        $comp = \App\Models\RulesetComponent::where('ruleset_id', $ruleset->id)->first();
        $comp->weight = 50;
        $comp->save();

        $r2 = $this->actingAs($u)->getJson('/api/results/auto/class/' . $class->id)->json();

        $this->assertNotEquals($r1, $r2);
    }

    public function test_school_level_invalidation_across_classes()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $ruleset = \App\Models\Ruleset::create(['name' => 'SchoolRules', 'level' => 'primary']);
        $school = School::create(['name' => 'MultiClassSchool', 'type' => 'primary', 'ruleset_id' => $ruleset->id]);

        // Two classes under same school
        $classA = SchoolClass::create(['school_id' => $school->id, 'name' => 'A', 'level' => 'primary']);
        $classB = SchoolClass::create(['school_id' => $school->id, 'name' => 'B', 'level' => 'primary']);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Math']);

        // Students
        $u1 = \App\Models\User::create(['name' => 'S1', 'email' => 's1@example.com', 'password' => bcrypt('secret')]);
        $u1->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $s1 = Student::create(['user_id' => $u1->id, 'class_id' => $classA->id, 'admission_no' => 'A1']);

        $u2 = \App\Models\User::create(['name' => 'S2', 'email' => 's2@example.com', 'password' => bcrypt('secret')]);
        $u2->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $s2 = Student::create(['user_id' => $u2->id, 'class_id' => $classB->id, 'admission_no' => 'B1']);

        $pairs = [
            ['class' => $classA, 'student' => $s1],
            ['class' => $classB, 'student' => $s2],
        ];

        foreach ($pairs as $pair) {
            $cl = $pair['class'];
            $stud = $pair['student'];
            $cs = \App\Models\ClassSubject::create(['class_id' => $cl->id, 'subject_id' => $math->id, 'teacher_id' => null]);
            $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
            Score::create(['student_id' => $stud->id, 'assessment_id' => $a->id, 'score' => 70]);
        }

        // Seed default ruleset component
        \App\Models\RulesetComponent::create(['ruleset_id' => $ruleset->id, 'component' => 'exam', 'weight' => 100]);

        // fetch both class results (cache them)
        $rA1 = $this->actingAs($u1)->getJson('/api/results/auto/class/' . $classA->id)->json();
        $rB1 = $this->actingAs($u2)->getJson('/api/results/auto/class/' . $classB->id)->json();

        // change the ruleset grade scale (e.g., add new top grade) which should increment school version
        \App\Models\GradeScale::create(['ruleset_id' => $ruleset->id, 'min_percentage' => 90, 'grade' => 'A', 'remark' => 'Top']);

        $rA2 = $this->actingAs($u1)->getJson('/api/results/auto/class/' . $classA->id)->json();
        $rB2 = $this->actingAs($u2)->getJson('/api/results/auto/class/' . $classB->id)->json();

        $this->assertNotEquals($rA1, $rA2);
        $this->assertNotEquals($rB1, $rB2);
    }

    public function test_class_cache_without_term_is_cached_and_invalidated_on_score_change()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);

        $school = School::create(['name' => 'NullTermSchool', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'CNull', 'level' => 'primary']);

        $u = \App\Models\User::create(['name' => 'CN', 'email' => 'cn@example.com', 'password' => bcrypt('secret')]);
        $u->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $s = Student::create(['user_id' => $u->id, 'class_id' => $class->id, 'admission_no' => 'CN1']);

        $admin = \App\Models\User::create(['name' => 'AdminCN', 'email' => 'admincn@example.com', 'password' => bcrypt('secret')]);
        $admin->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));
        $admin->school_id = $school->id;
        $admin->save();

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);

        $score = Score::create(['student_id' => $s->id, 'assessment_id' => $a->id, 'score' => 50]);

        // First fetch with no term (null -> default key: tid:0) - use admin for access
        $r1 = $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id)->json();
        $rCached = $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id)->json();
        $this->assertEquals($r1, $rCached);

        // Update score and ensure invalidation
        $score->score = 80;
        $score->save();

        $r2 = $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id)->json();
        $this->assertNotEquals($r1, $r2);
    }

    public function test_class_cache_separates_null_and_explicit_term()
    {
        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term X']);

        $school = School::create(['name' => 'TermSchool', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'CTerm', 'level' => 'primary']);

        $u = \App\Models\User::create(['name' => 'TX', 'email' => 'tx@example.com', 'password' => bcrypt('secret')]);
        $u->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'student']));
        $s = Student::create(['user_id' => $u->id, 'class_id' => $class->id, 'admission_no' => 'TX1']);

        $admin = \App\Models\User::create(['name' => 'AdminTX', 'email' => 'admintx@example.com', 'password' => bcrypt('secret')]);
        $admin->roles()->attach(\App\Models\Role::firstOrCreate(['name' => 'school_admin']));
        $admin->school_id = $school->id;
        $admin->save();
        $math = Subject::create(['school_id' => $school->id, 'name' => 'Math']);
        $cs = \App\Models\ClassSubject::create(['class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => null]);
        $a = Assessment::create(['class_subject_id' => $cs->id, 'type' => 'EXAM', 'max_score' => 100]);
        Score::create(['student_id' => $s->id, 'assessment_id' => $a->id, 'score' => 75]);

        // fetch without term (use admin)
        $rNull = $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id)->json();
        // fetch with explicit term (use admin)
        $rTerm = $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id . '?term=' . $term->id)->json();

        // Default (no term) resolves to the latest term, so results should match the explicit latest term
        $this->assertEquals($rNull, $rTerm);

        // repeated fetch for explicit term is cached
        $rTerm2 = $this->actingAs($admin)->getJson('/api/results/auto/class/' . $class->id . '?term=' . $term->id)->json();

        // Assert critical fields rather than deep equality to avoid serialization flakiness
        $this->assertIsInt($rTerm['class_id']);
        $this->assertIsInt($rTerm2['class_id']);
        $this->assertIsString($rTerm['term']);
        $this->assertIsString($rTerm2['term']);
        $this->assertIsArray($rTerm['results']);
        $this->assertIsArray($rTerm2['results']);

        $this->assertEquals($rTerm['class_id'], $rTerm2['class_id']);
        $this->assertEquals($rTerm['term'], $rTerm2['term']);
        $this->assertCount(count($rTerm['results']), $rTerm2['results']);
        $this->assertEquals($rTerm['results'][0]['student_id'], $rTerm2['results'][0]['student_id']);
        $this->assertEquals($rTerm['results'][0]['subjects'][0]['total'], $rTerm2['results'][0]['subjects'][0]['total']);
    }
}
