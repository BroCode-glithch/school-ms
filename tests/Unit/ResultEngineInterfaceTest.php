<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\ResultEngine\PrimaryResultService;
use App\Services\ResultEngine\SecondaryResultService;
use App\Services\ResultEngine\Contracts\ResultEngineInterface;
use App\Models\AcademicSession;
use App\Models\Term;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;

class ResultEngineInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_primary_and_secondary_implement_interface()
    {
        $primary = new PrimaryResultService();
        $secondary = new SecondaryResultService();

        $this->assertInstanceOf(ResultEngineInterface::class, $primary);
        $this->assertInstanceOf(ResultEngineInterface::class, $secondary);

        $session = AcademicSession::create(['name' => '2025/2026']);
        $term = Term::create(['academic_session_id' => $session->id, 'name' => 'Term 1']);
        $school = School::create(['name' => 'Test School', 'type' => 'primary']);
        $class = SchoolClass::create(['school_id' => $school->id, 'name' => 'Primary 1', 'level' => 1]);
        $user = \App\Models\User::create(['name' => 'Iface Student', 'email' => 'iface@example.com', 'password' => bcrypt('secret')]);
        $student = Student::create(['user_id' => $user->id, 'class_id' => $class->id, 'admission_no' => 'S100']);

        $pRes = $primary->compute($student, $term);
        $sRes = $secondary->compute($student, $term);

        $this->assertIsArray($pRes);
        $this->assertIsArray($sRes);
    }
}
