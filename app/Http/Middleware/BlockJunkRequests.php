<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Application-level fallback protection (Cloudflare is the primary layer).
 * Must run AFTER TrustProxies (registered with append()) so $request->ip() is the
 * real client IP.
 *
 *  - unwanted crawlers  -> 403
 *  - scanner probes     -> 404 (short ban only after MANY probes)
 *  - legacy /novel URLs -> 410
 *  - flood              -> 429 only (never bans the IP)
 */
class BlockJunkRequests
{
    private const BAD_BOTS = [
        'petalbot', 'ahrefsbot', 'semrushbot', 'mj12bot', 'dotbot',
        'bytespider', 'dataforseobot', 'blexbot', 'serpstatbot',
        'barkrowler', 'zoominfobot', 'megaindex', 'seekport',
    ];

    /** Global per-IP limit per minute (shared NAT friendly). */
    private const GLOBAL_PER_MINUTE = 300;

    /** Scanner probes within 10 min before a short ban. */
    private const PROBE_THRESHOLD = 10;

    /** Ban length for scanners (seconds). */
    private const SCANNER_BAN_SECONDS = 600;

    public function handle(Request $request, Closure $next)
    {
        $ip = (string) $request->ip();
        $path = strtolower(rawurldecode('/' . ltrim($request->getPathInfo(), '/')));
        $path = preg_replace('#/{2,}#', '/', $path);

        // PayOS webhook: never limited here (signature verified in controller).
        if ($path === '/api/webhooks/payos') {
            return $next($request);
        }

        // Only track real public client IPs. Private/reserved IPs (proxy, load balancer,
        // misconfigured trust) are never banned/limited to avoid blocking everyone.
        $trackable = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

        // 0. Currently banned scanner (key "scanban:" – old "ban:" keys are ignored).
        if ($trackable && ($until = Cache::get("scanban:$ip"))) {
            return response('Forbidden', 403, ['Retry-After' => max(1, (int) $until - time())]);
        }

        // 1. Legacy URLs of the previous domain owner -> 410.
        if (preg_match('#^/(novel|truyen|doc-truyen|tag|the-loai|wp-content|wp-includes)(/|$)#', $path)) {
            return response('Gone', 410, ['Cache-Control' => 'public, max-age=86400']);
        }

        // 2. Scanner probes.
        if (
            preg_match('#/\.(?!well-known)#', $path)
            || preg_match('#^/(actuator|wp-admin|wp-login|xmlrpc|phpmyadmin|cgi-bin|rest/settings|server-status|telescope|_ignition)#', $path)
            || preg_match('#\.(ya?ml|sql|bak|old|ini|conf|env|properties)$#', $path)
        ) {
            if ($trackable) {
                RateLimiter::hit("probe:$ip", 600);
                if (RateLimiter::attempts("probe:$ip") >= self::PROBE_THRESHOLD) {
                    $until = time() + self::SCANNER_BAN_SECONDS;
                    Cache::put("scanban:$ip", $until, self::SCANNER_BAN_SECONDS);
                    RateLimiter::clear("probe:$ip");
                    Log::warning('ip_banned', [
                        'ip' => $ip,
                        'reason' => 'scanner',
                        'path' => $path,
                        'ua' => substr((string) $request->userAgent(), 0, 150),
                        'cf_ray' => $request->header('CF-Ray'),
                        'ban_seconds' => self::SCANNER_BAN_SECONDS,
                    ]);
                }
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

        // 4. Global flood limit: 429 only, no ban.
        if ($trackable) {
            $key = "rl:$ip";
            if (RateLimiter::tooManyAttempts($key, self::GLOBAL_PER_MINUTE)) {
                return response('Too Many Requests', 429, ['Retry-After' => RateLimiter::availableIn($key)]);
            }
            RateLimiter::hit($key, 60);
        }

        return $next($request);
    }
}
