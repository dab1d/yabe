<?php

use App\Http\Middleware\CloseExpiredAuctions;
use App\Http\Middleware\EnsureUserNotBlocked;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Ends every other session of a user when their password hash changes
        $middleware->authenticateSessions();
        // Enforce blocked-account logout for every web route, including routes added later.
        $middleware->web(append: [EnsureUserNotBlocked::class, CloseExpiredAuctions::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
