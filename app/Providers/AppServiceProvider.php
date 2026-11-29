<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        RateLimiter::for('admin-password-reset', function (Request $request): array {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(3)->by($email.'|'.$request->ip()),
                Limit::perHour(10)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('admin-otp-verification', function (Request $request): array {
            $resetId = (string) $request->session()->get('admin_password_reset.id', 'unknown');

            return [
                Limit::perMinute(10)->by($resetId.'|'.$request->ip()),
                Limit::perHour(30)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('admin-password-change', function (Request $request): Limit {
            return Limit::perMinute(5)->by(($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->ip());
        });
    }
}
