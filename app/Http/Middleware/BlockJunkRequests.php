<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Cheap first line of defence (runs before session/auth/DB/view):
 *  - unwanted crawlers (403), scanners (404 + escalating ban),
 *  - legacy-domain URLs (410),
 *  - global per-IP flood limit (429 + escalating ban).
 * Client IP comes from $request->ip() (Trusted Proxies configured in bootstrap/app.php).
 */
class BlockJunkRequests
{
    private const BAD_BOTS = [
        'petalbot', 'ahrefsbot', 'semrushbot', 'mj12bot', 'dotbot',
        'bytespider', 'dataforseobot', 'blexbot', 'serpstatbot',
        'barkrowler', 'zoominfobot', 'megaindex', 'seekport',
    ];

    /** Global limit per IP per minute (pages + API combined). */
    private const GLOBAL_PER_MINUTE = 120;

    /** Ban durations (seconds) by repeat-offence level: 5 min, 30 min, 1 h. */
    private const BAN_STEPS = [300, 1800, 3600];

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        // Normalise: lower-case, decode, collapse slashes/dots to defeat encoding tricks.
        $path = strtolower(rawurldecode('/' . ltrim($request->getPathInfo(), '/')));
        $path = preg_replace('#/{2,}#', '/', $path);

        // PayOS webhook: never rate-limited/banned here (signature is verified in controller).
        if ($path === '/api/webhooks/payos') {
            return $next($request);
        }

        // 0. Already banned.
        if (Cache::has("ban:$ip")) {
            return response('Forbidden', 403, ['Retry-After' => 300]);
        }

        // 1. Legacy URLs of the previous domain owner -> 410 Gone (Googlebot needs this).
        if (preg_match('#^/(novel|truyen|doc-truyen|tag|the-loai|wp-content|wp-includes)(/|$)#', $path)) {
            return response('Gone', 410, ['Cache-Control' => 'public, max-age=86400']);
        }

        // 2. Scanners probing secrets / admin panels of other stacks.
        if (
            preg_match('#/\.(?!well-known)#', $path)
            || preg_match('#^/(actuator|wp-admin|wp-login|xmlrpc|phpmyadmin|vendor|cgi-bin|rest/settings|server-status|telescope|_ignition)#', $path)
            || preg_match('#\.(ya?ml|sql|bak|old|ini|log|conf|zip|tar|gz|php\d?|env|properties)$#', $path)
        ) {
            // 3 probes within 10 minutes => escalating ban.
            RateLimiter::hit("probe:$ip", 600);
            if (RateLimiter::attempts("probe:$ip") >= 3) {
                $this->ban($ip, 'scanner', $path, $request);
            }
            return response('Not Found', 404, ['Cache-Control' => 'public, max-age=3600']);
        }

        // 3. Unwanted crawlers.
        $ua = strtolower((string) $request->userAgent());
        if ($ua !== '') {
            foreach (self::BAD_BOTS as $bot) {
                if (str_contains($ua, $bot)) {
                    return response('Forbidden', 403);
                }
            }
        }

        // 4. Global flood limit. (Real static files are served by the web server and
        //    never reach PHP, so no extension-based exemption here.)
        $key = "rl:$ip";
        if (RateLimiter::tooManyAttempts($key, self::GLOBAL_PER_MINUTE)) {
            // Count ONE violation per 60s window, not one per rejected request.
            if (RateLimiter::attempt("viol-window:$ip", 1, fn () => true, 60)) {
                RateLimiter::hit("viol:$ip", 3600);
                if (RateLimiter::attempts("viol:$ip") >= 3) {
                    $this->ban($ip, 'flood', $path, $request);
                }
            }
            return response('Too Many Requests', 429, ['Retry-After' => RateLimiter::availableIn($key)]);
        }
        RateLimiter::hit($key, 60);

        return $next($request);
    }

    private function ban(string $ip, string $reason, string $path, Request $request): void
    {
        // Escalate: number of previous bans in last 24h selects duration.
        RateLimiter::hit("banlevel:$ip", 86400);
        $level = min(RateLimiter::attempts("banlevel:$ip"), count(self::BAN_STEPS)) - 1;
        $seconds = self::BAN_STEPS[max($level, 0)];
        if ($reason === 'scanner') {
            $seconds = max($seconds, 3600); // scanners: at least 1 h
        }
        Cache::put("ban:$ip", $reason, $seconds);
        RateLimiter::clear("probe:$ip");
        RateLimiter::clear("viol:$ip");

        // Log only ban events (no tokens/cookies/body) to keep log volume low.
        Log::warning('ip_banned', [
            'ip' => $ip,
            'reason' => $reason,
            'path' => $path,
            'method' => $request->method(),
            'ua' => substr((string) $request->userAgent(), 0, 150),
            'cf_ray' => $request->header('CF-Ray'),
            'ban_seconds' => $seconds,
        ]);
    }
}
