<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);

    // Teacher routes
    Route::middleware('role:teacher')->group(function () {
        Route::get('/teacher/classes', [TeacherController::class, 'classes']);
        Route::get('/teacher/subjects/{class_id}', [TeacherController::class, 'subjects']);
        Route::post('/attendance/mark', [TeacherController::class, 'markAttendance']);
        Route::post('/scores/submit', [TeacherController::class, 'submitScores']);
    });

    // Student routes
    Route::middleware('role:student')->group(function () {
        Route::get('/results/student/{id}', [StudentController::class, 'results']);
    });

    // Admin routes
    Route::middleware('role:school_admin')->group(function () {
        Route::get('/results/class/{id}', [AdminController::class, 'classResults']);
        Route::get('/schools', [AdminController::class, 'schools']);
    });

    // New unified results API (auto-select engine by school/type)
    Route::prefix('results/auto')->group(function () {
        Route::get('/student/{student}', [\App\Http\Controllers\Api\ResultController::class, 'studentResult']);
        Route::get('/class/{class}', [\App\Http\Controllers\Api\ResultController::class, 'classResult']);
    });
});
