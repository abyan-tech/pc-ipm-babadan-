<?php

namespace App\Providers;

use App\Models\LpjDocument;
use App\Models\Period;
use App\Policies\LpjDocumentPolicy;
use App\Policies\PeriodPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(LpjDocument::class, LpjDocumentPolicy::class);
        Gate::policy(Period::class, PeriodPolicy::class);
    }
}
