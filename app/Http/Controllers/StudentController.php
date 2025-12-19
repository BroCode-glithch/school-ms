<?php

namespace App\Http\Controllers;

use App\Models\Student;

class StudentController extends Controller
{
    public function results($id)
    {
        $student = Student::with(['class', 'user'])->findOrFail($id);
        // placeholder: return student and empty results
        return response()->json(['student' => $student, 'results' => []]);
    }
}
