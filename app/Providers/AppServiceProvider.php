<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $input = $request->input('email');
            $email = is_string($input) ? Str::lower(trim(Str::limit($input, 254, ''))) : '';
            $ip = $request->ip();

            return [
                Limit::perMinute(25)->by("ip:{$ip}"),
                Limit::perMinutes(5, 5)->by('account:'.hash('sha256', $email)),
            ];
        });
        RateLimiter::for('oauth', fn (Request $request) => Limit::perMinute(15)->by($request->ip()));
        RateLimiter::for('tracking', fn (Request $request) => Limit::perMinute(40)->by($request->ip()));
    }
}
