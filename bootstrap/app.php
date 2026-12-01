<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind Cloudflare / Laravel Cloud load balancer: trust forwarded headers
        // so $request->ip() returns the real client IP.
        $middleware->trustProxies(at: '*');
        // IMPORTANT: append (NOT prepend) so the built-in TrustProxies middleware runs
        // first; otherwise $request->ip() is the proxy IP shared by ALL visitors and a
        // single ban/limit hit blocks the whole site.
        $middleware->append(\App\Http\Middleware\BlockJunkRequests::class);
        $middleware->web(append: [
            \App\Http\Middleware\SocialCrawlerSeoMiddleware::class,
        ]);
        $middleware->alias([
            'jwt.auth' => \App\Http\Middleware\JwtAuthenticate::class,
            'jwt.optional' => \App\Http\Middleware\JwtOptionalAuthenticate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
