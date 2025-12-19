<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use App\Services\ResultCacheService;

class ResultCacheServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_version_get_and_increment()
    {
        $svc = new ResultCacheService();

        $this->assertEquals(1, $svc->getStudentVersion(123));

        $svc->incrementStudentVersion(123);
        $this->assertEquals(2, $svc->getStudentVersion(123));

        // multiple increments
        $svc->incrementStudentVersion(123);
        $this->assertEquals(3, $svc->getStudentVersion(123));
    }

    public function test_class_and_school_version_get_and_increment()
    {
        $svc = new ResultCacheService();

        $this->assertEquals(1, $svc->getClassVersion(44));
        $svc->incrementClassVersion(44);
        $this->assertEquals(2, $svc->getClassVersion(44));

        $this->assertEquals(1, $svc->getSchoolVersion(7));
        $svc->incrementSchoolVersion(7);
        $this->assertEquals(2, $svc->getSchoolVersion(7));
    }

    public function test_student_cache_key_includes_versions()
    {
        $svc = new ResultCacheService();

        $mockStudent = new \App\Models\Student();
        $mockStudent->id = 200;
        $mockClass = new \App\Models\SchoolClass();
        $mockClass->id = 10;
        $mockSchool = new \App\Models\School();
        $mockSchool->id = 3;
        $mockClass->setRelation('school', $mockSchool);
        $mockStudent->setRelation('class', $mockClass);

        $key1 = $svc->studentCacheKey($mockStudent, null);
        $this->assertStringContainsString('result:student:200:term:0:sv:1:scv:1', $key1);

        $svc->incrementStudentVersion(200);
        $key2 = $svc->studentCacheKey($mockStudent, null);
        $this->assertStringContainsString('sv:2', $key2);

        $svc->incrementSchoolVersion(3);
        $key3 = $svc->studentCacheKey($mockStudent, null);
        $this->assertStringContainsString('scv:2', $key3);
    }
}
