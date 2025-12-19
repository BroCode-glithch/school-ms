<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    protected $fillable = ['ruleset_id', 'min_percentage', 'grade', 'remark'];

    public function ruleset()
    {
        return $this->belongsTo(Ruleset::class);
    }

    protected static function booted()
    {
        static::saved(function ($scale) {
            try {
                $rulesetId = $scale->ruleset_id;
                $schoolIds = \App\Models\School::where('ruleset_id', $rulesetId)->pluck('id');
                $svc = new \App\Services\ResultCacheService();
                foreach ($schoolIds as $sid) {
                    $svc->incrementSchoolVersion($sid);
                }
            } catch (\Exception $e) {
                // swallow
            }
        });

        static::deleted(function ($scale) {
            try {
                $rulesetId = $scale->ruleset_id;
                $schoolIds = \App\Models\School::where('ruleset_id', $rulesetId)->pluck('id');
                $svc = new \App\Services\ResultCacheService();
                foreach ($schoolIds as $sid) {
                    $svc->incrementSchoolVersion($sid);
                }
            } catch (\Exception $e) {
                // swallow
            }
        });
    }
}
