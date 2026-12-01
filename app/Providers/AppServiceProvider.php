<?php

namespace App\Providers;

use App\Database\PostgresConnection;
use Illuminate\Database\Connection;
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
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new PostgresConnection($connection, $database, $prefix, $config);
        });

        // Per-endpoint rate limiters (see routes/api.php)
        $ipKey = fn (Request $r) => $r->ip();
        $userKey = fn (Request $r) => $r->bearerToken() ? 'u:' . sha1($r->bearerToken()) : 'ip:' . $r->ip();

        RateLimiter::for('auth-login', fn (Request $r) => [
            Limit::perMinute(5)->by('login-ip:' . $r->ip()),
            Limit::perMinute(5)->by('login-acct:' . strtolower((string) $r->input('email', $r->input('username', ''))) . '|' . $r->ip()),
        ]);
        RateLimiter::for('auth-register', fn (Request $r) => Limit::perMinute(5)->by($ipKey($r)));
        RateLimiter::for('auth-otp', fn (Request $r) => Limit::perMinute(5)->by($ipKey($r)));
        RateLimiter::for('write-content', fn (Request $r) => Limit::perMinute(10)->by($userKey($r)));
        RateLimiter::for('payment', fn (Request $r) => Limit::perMinute(10)->by($userKey($r)));
        RateLimiter::for('progress', fn (Request $r) => Limit::perMinute(60)->by($userKey($r)));
        RateLimiter::for('episode-audio', fn (Request $r) => Limit::perMinute(30)->by($userKey($r)));
    }
}
