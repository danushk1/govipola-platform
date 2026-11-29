<?php

use App\Http\Middleware\EnsureUserNotBanned;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeadersMiddleware::class);
        $middleware->appendToGroup('web', [
            SetLocale::class,
            EnsureUserNotBanned::class,
        ]);

        // PayHere IPN Webhook is server-to-server and cannot send a CSRF token
        $middleware->validateCsrfTokens(except: [
            'payments/payhere/notify',
        ]);

        $middleware->alias([
            'not.banned' => EnsureUserNotBanned::class,
            'set.locale' => SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
