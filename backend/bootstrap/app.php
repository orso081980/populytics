<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\IsAdmin::class,
        ]);
        
        // Enable CSRF protection for API routes when using Sanctum SPA authentication
        $middleware->validateCsrfTokens(except: [
            // Keep any routes that should be exempt from CSRF here if needed
        ]);
        
        // Ensure cookies are encrypted for Sanctum SPA
        $middleware->encryptCookies(except: [
            // Keep any cookies that should not be encrypted here if needed
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
