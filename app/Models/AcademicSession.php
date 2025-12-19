<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicSession extends Model
{
    //
    protected $fillable = ['name'];

    public function terms()
    {
        return $this->hasMany(Term::class);
    }

    
}
