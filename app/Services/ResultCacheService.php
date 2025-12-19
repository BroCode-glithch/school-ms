<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use App\Models\Term;
use App\Models\Student;
use App\Models\SchoolClass;

class ResultCacheService
{
    protected int $ttl;

    public function __construct()
    {
        $this->ttl = config('results.cache_ttl_seconds', 3600);
    }

    /* Version helpers */
    public function getStudentVersion(int $studentId): int
    {
        return (int) Cache::get($this->studentVersionKey($studentId), 1);
    }

    public function incrementStudentVersion(int $studentId): int
    {
        $key = $this->studentVersionKey($studentId);
        if (Cache::has($key)) {
            return (int) Cache::increment($key);
        }

        Cache::put($key, 2, $this->ttl);
        return 2;
    }

    public function getClassVersion(int $classId): int
    {
        return (int) Cache::get($this->classVersionKey($classId), 1);
    }

    public function incrementClassVersion(int $classId): int
    {
        $key = $this->classVersionKey($classId);
        if (Cache::has($key)) {
            return (int) Cache::increment($key);
        }

        Cache::put($key, 2, $this->ttl);
        return 2;
    }

    public function getSchoolVersion(int $schoolId): int
    {
        return (int) Cache::get($this->schoolVersionKey($schoolId), 1);
    }

    public function incrementSchoolVersion(int $schoolId): int
    {
        $key = $this->schoolVersionKey($schoolId);
        if (Cache::has($key)) {
            return (int) Cache::increment($key);
        }

        Cache::put($key, 2, $this->ttl);
        return 2;
    }

    /* Key builders */
    public function studentCacheKey(Student $student, ?Term $term): string
    {
        $sid = $student->id;
        $tid = $term->id ?? 0;
        $sv = $this->getStudentVersion($sid);
        $scv = $this->getSchoolVersion($student->class->school->id ?? 0);

        return "result:student:{$sid}:term:{$tid}:sv:{$sv}:scv:{$scv}";
    }

    public function classCacheKey(SchoolClass $class, ?Term $term): string
    {
        $cid = $class->id;
        $tid = $term->id ?? 0;
        $cv = $this->getClassVersion($cid);
        $scv = $this->getSchoolVersion($class->school_id ?? 0);

        return "result:class:{$cid}:term:{$tid}:cv:{$cv}:scv:{$scv}";
    }

    /* Remember wrappers */
    public function rememberStudentResult(Student $student, ?Term $term, callable $callback)
    {
        $key = $this->studentCacheKey($student, $term);
        return Cache::remember($key, $this->ttl, $callback);
    }

    public function rememberClassResult(SchoolClass $class, ?Term $term, callable $callback)
    {
        $key = $this->classCacheKey($class, $term);
        return Cache::remember($key, $this->ttl, $callback);
    }

    /* Helpers */
    protected function studentVersionKey(int $id): string
    {
        return "result_version:student:{$id}";
    }

    protected function classVersionKey(int $id): string
    {
        return "result_version:class:{$id}";
    }

    protected function schoolVersionKey(int $id): string
    {
        return "result_version:school:{$id}";
    }
}
