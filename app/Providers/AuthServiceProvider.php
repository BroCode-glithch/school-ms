<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Score;
use App\Models\Ruleset;
use App\Models\RulesetComponent;
use App\Policies\SchoolClassPolicy;
use App\Policies\StudentPolicy;
use App\Policies\ScorePolicy;
use App\Policies\RulesetPolicy;
use App\Policies\RulesetComponentPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        SchoolClass::class => SchoolClassPolicy::class,
        Student::class => StudentPolicy::class,
        Score::class => ScorePolicy::class,
        Ruleset::class => RulesetPolicy::class,
        RulesetComponent::class => RulesetComponentPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Global gate example (optional)
        Gate::define('manage-school', function ($user) {
            return $user->hasRole('super_admin') || $user->hasRole('school_admin');
        });
    }
}
