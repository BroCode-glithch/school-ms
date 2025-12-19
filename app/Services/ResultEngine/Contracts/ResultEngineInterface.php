<?php

namespace App\Services\ResultEngine\Contracts;

use App\Models\Student;
use App\Models\Term;

interface ResultEngineInterface
{
    /**
     * Compute results for a student in a given term.
     * Returns an associative array DTO.
     *
     * @param Student $student
     * @param Term $term
     * @return array
     */
    public function compute(Student $student, Term $term): array;
}
