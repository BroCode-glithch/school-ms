<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruleset extends Model
{
    protected $fillable = ['name', 'level'];

    public function gradeScales()
    {
        return $this->hasMany(GradeScale::class);
    }
}
