<?php

use App\Http\Middleware\RequireMoneyMember;
use App\Http\Middleware\RequireProfile;
use App\Http\Middleware\SendAppVersion;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only nginx (inside the app network) can reach php-fpm; it relays
        // cloudflared's X-Forwarded-* headers so URLs and client IPs are correct.
        $middleware->trustProxies(at: '*');
        $middleware->statefulApi();
        $middleware->api(prepend: [SendAppVersion::class]);
        $middleware->alias([
            'profile' => RequireProfile::class,
            'money.member' => RequireMoneyMember::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
