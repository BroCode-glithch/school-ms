<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    protected $fillable = ['name', 'type', 'ruleset_id'];

    public function classes()
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    protected static function booted()
    {
        static::saved(function ($school) {
            try {
                if ($school->wasChanged('ruleset_id')) {
                    $svc = new \App\Services\ResultCacheService();
                    $svc->incrementSchoolVersion($school->id);
                }
            } catch (\Exception $e) {
                // swallow
            }
        });
    }
}
