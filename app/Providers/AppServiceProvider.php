<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Services\Sms\LogSmsSender;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Only a log driver exists so far; outside local/testing SmsSender stays
        // unbound and registration responds with 503.
        if ($this->app->environment('local', 'testing')) {
            $this->app->bind(SmsSender::class, LogSmsSender::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
