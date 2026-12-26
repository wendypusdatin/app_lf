<?php

namespace App\Providers;

use App\Http\Middleware\EnforceModuleAccessMiddleware;
use App\Models\User;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('local') && ! $this->app->runningInConsole()) {
            $host = request()->getSchemeAndHttpHost();
            if ($host !== '') {
                URL::forceRootUrl($host);
            }
        }
    }
}