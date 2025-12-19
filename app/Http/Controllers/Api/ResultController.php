<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Services\ResultEngine\PrimaryResultService;
use App\Services\ResultEngine\SecondaryResultService;
use App\Models\Term;
use App\Services\ResultCacheService;

class ResultController extends Controller
{
    public function studentResult(Request $request, Student $student)
    {
        $this->authorize('view', $student);

        $school = $student->class->school ?? null;
        $engine = $this->resolveEngine($school);

        $term = $this->resolveTerm($request->get('term'));

        // Use caching for student results
        $cache = new ResultCacheService();
        $result = $cache->rememberStudentResult($student, $term, function () use ($engine, $student, $term) {
            return $engine->compute($student, $term);
        });

        // Return a DTO (API Resource)
        return new \App\Http\Resources\StudentResultResource($result);
    }

    public function classResult(Request $request, SchoolClass $class)
    {
        $this->authorize('view', $class);

        $school = $class->school ?? null;
        $students = $class->students()->with('user')->get();

        $engine = $this->resolveEngine($school);

        $term = $this->resolveTerm($request->get('term'));

        $cache = new ResultCacheService();

        $results = $students->map(function ($student) use ($engine, $term, $cache) {
            return $cache->rememberStudentResult($student, $term, function () use ($engine, $student, $term) {
                return $engine->compute($student, $term);
            });
        });

        // Optionally cache the class level aggregation too
        $classResult = $cache->rememberClassResult($class, $term, function () use ($class, $term, $results) {
            return ['class_id' => $class->id, 'term' => $term->name ?? null, 'results' => $results];
        });

        // Wrap in API Resource DTO
        return new \App\Http\Resources\ClassResultResource($classResult);
    }

    protected function resolveEngine($school)
    {
        $type = $school->type ?? 'primary';
        if ($type === 'secondary') {
            return new SecondaryResultService();
        }

        return new PrimaryResultService();
    }

    protected function resolveTerm($termCandidate)
    {
        if ($termCandidate instanceof Term) {
            return $termCandidate;
        }

        if (is_numeric($termCandidate)) {
            return Term::find($termCandidate);
        }

        if (is_string($termCandidate)) {
            return Term::where('name', $termCandidate)->first();
        }

        // Default: latest/first term
        return Term::latest('id')->first();
    }
}
