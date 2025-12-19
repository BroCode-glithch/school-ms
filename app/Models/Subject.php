<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $fillable = ['school_id', 'name', 'credit_unit'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
