<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SitemapController;

// Dynamic XML Sitemap for Search Engines
Route::get('/sitemap.xml', [SitemapController::class, 'index']);

// Dynamic robots.txt generated using APP_URL / request URL
Route::get('/robots.txt', function () {
    $content = implode("\n", [
        'User-agent: PetalBot',
        'Disallow: /',
        '',
        'User-agent: AhrefsBot',
        'Disallow: /',
        '',
        'User-agent: SemrushBot',
        'Disallow: /',
        '',
        'User-agent: MJ12bot',
        'Disallow: /',
        '',
        'User-agent: Bytespider',
        'Disallow: /',
        '',
        'User-agent: *',
        'Crawl-delay: 10',
        'Disallow: /admin',
        'Disallow: /profile',
        'Disallow: /history',
        'Disallow: /follows',
        'Disallow: /api/admin/',
        'Disallow: /api/user/',
        'Disallow: /api/payment/',
        'Allow: /api/',
        '',
        'Sitemap: ' . rtrim(url('/'), '/') . '/sitemap.xml',
    ]);

    return response($content, 200)->header('Content-Type', 'text/plain');
});

// Vue SPA routes (must match resources/js/router/index.js).
// Any other URL returns a real 404 instead of the SPA with HTTP 200 (soft-404).
Route::get('/{any?}', function () {
    return view('app');
})->where('any', '^(?:home|library|community|vip|auth|profile|history|follows|admin(?:/.*)?|story/[^/]+)?$');

Route::fallback(function () {
    return response('<!doctype html><meta charset="utf-8"><title>404</title>'
        . '<h1>404 - Không tìm thấy trang</h1><a href="/">Về trang chủ</a>', 404);
});

