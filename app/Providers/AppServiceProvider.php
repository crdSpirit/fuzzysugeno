<?php

namespace App\Providers;

use App\Models\Sparepart;
use App\Observers\SparepartObserver;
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
        Sparepart::observe(SparepartObserver::class);
    }
}
