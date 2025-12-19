<?php

namespace App\Http\Controllers;

use App\Models\TeacherAssignment;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    public function classes(Request $request)
    {
        $user = $request->user();
        $classes = TeacherAssignment::where('teacher_id', $user->id)->with('class')->get()->pluck('class');
        return response()->json($classes);
    }

    public function subjects($class_id)
    {
        $subjects = TeacherAssignment::where('class_id', $class_id)->with('subject')->get()->pluck('subject');
        return response()->json($subjects);
    }

    public function markAttendance(Request $request)
    {
        // placeholder implementation
        return response()->json(['message' => 'Attendance marked (stub)']);
    }

    public function submitScores(Request $request)
    {
        // placeholder implementation
        return response()->json(['message' => 'Scores submitted (stub)']);
    }
}
