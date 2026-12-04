<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('owner-login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('public-donation-submit', function (Request $request): array {
            $ip = (string) $request->ip();

            // Per-IP layered limits only — intentionally no shared global bucket so
            // low-cost junk POSTs from a few attacker IPs cannot lock out real donors.
            return [
                Limit::perMinute(3)->by('donation-min|'.$ip),
                Limit::perHour(8)->by('donation-hour|'.$ip),
                Limit::perDay(15)->by('donation-day|'.$ip),
            ];
        });

        RateLimiter::for('public-expense-proof', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('owner-password-update', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(5)->by((string) $key);
        });
    }
}
