<?php

use App\Http\Middleware\EnsureGuestIdentity;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
        // Hosts put the app behind a proxy; without this every visitor shares the
        // proxy's IP and the per-IP limits become one global limit. Narrow this to
        // your host's proxy IPs once you know them.
        $middleware->trustProxies(at: '*');

        // Create the guest identity before `auth` checks for a logged-in user.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureGuestIdentity::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
