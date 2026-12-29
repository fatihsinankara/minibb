<?php

use App\Http\Middleware\RejectMalformedInput;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackLastActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only our own host: password reset links are built from the request's Host header.
        // Closure, because config is not loaded yet when this callback runs.
        $middleware->trustHosts(
            at: fn () => ['^'.preg_quote((string) parse_url((string) config('app.url'), PHP_URL_HOST)).'$'],
            subdomains: false,
        );
        $middleware->prepend(RejectMalformedInput::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [TrackLastActivity::class]);
        $middleware->authenticateSessions();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
