<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RulesetComponent extends Model
{
    protected $fillable = ['ruleset_id', 'component', 'weight'];

    public function ruleset()
    {
        return $this->belongsTo(Ruleset::class);
    }

    protected static function booted()
    {
        static::saved(function ($comp) {
            try {
                $rulesetId = $comp->ruleset_id;
                $schoolIds = \App\Models\School::where('ruleset_id', $rulesetId)->pluck('id');
                $svc = new \App\Services\ResultCacheService();
                foreach ($schoolIds as $sid) {
                    $svc->incrementSchoolVersion($sid);
                }
            } catch (\Exception $e) {
                // swallow
            }
        });

        static::deleted(function ($comp) {
            try {
                $rulesetId = $comp->ruleset_id;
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
