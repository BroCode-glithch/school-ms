<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    //

    protected $fillable = ['academic_session_id', 'name'];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    
}
