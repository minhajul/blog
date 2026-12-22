<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up'
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Mail clients post one-click unsubscribes without a CSRF token; the signed URL protects them.
        $middleware->preventRequestForgery(except: ['unsubscribe/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
