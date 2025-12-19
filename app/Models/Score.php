<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    protected $fillable = [
        'student_id',
        'assessment_id',
        'score'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    /**
     * Helper to get the subject via the assessment -> classSubject -> subject relationship
     */
    public function subject()
    {
        return $this->hasOneThrough(Subject::class, ClassSubject::class, 'id', 'id', 'assessment_id', 'subject_id');
    }

    protected static function booted()
    {
        static::saved(function ($score) {
            try {
                $studentId = $score->student_id;
                $student = $score->student;
                $classId = $student->class_id ?? null;

                $svc = new \App\Services\ResultCacheService();
                if ($studentId) {
                    $svc->incrementStudentVersion($studentId);
                }
                if ($classId) {
                    $svc->incrementClassVersion($classId);
                }
            } catch (\Exception $e) {
                // swallow; cache best-effort
            }
        });

        static::deleted(function ($score) {
            try {
                $studentId = $score->student_id;
                $student = $score->student;
                $classId = $student->class_id ?? null;

                $svc = new \App\Services\ResultCacheService();
                if ($studentId) {
                    $svc->incrementStudentVersion($studentId);
                }
                if ($classId) {
                    $svc->incrementClassVersion($classId);
                }
            } catch (\Exception $e) {
                // swallow
            }
        });
    }
}
