<?php

namespace App\Http\Controllers;

use App\Models\School;

class AdminController extends Controller
{
    public function classResults($id)
    {
        // placeholder: return empty results
        return response()->json(['class_id' => $id, 'results' => []]);
    }

    public function schools()
    {
        return School::all();
    }
}
