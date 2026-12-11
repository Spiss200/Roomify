<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('booking-lookup', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('suggest', function (Request $request) {
            $limit = max(5, (int) config('search.suggest_rate_limit_per_minute', 30));
            $key = $request->ip() ?: ($request->hasSession() ? $request->session()->getId() : 'unknown');
            return Limit::perMinute($limit)->by((string) $key);
        });
    }
}
