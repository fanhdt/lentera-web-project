<?php
// bootstrap/app.php

use App\Http\Middleware\EnsureLabAccess;
use App\Http\Middleware\EnsureRole;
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
    
    ->withMiddleware(function (Middleware $middleware) {
        // Daftarkan Inertia middleware
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

         $middleware->trustProxies(at: '*'); 

          $middleware->validateCsrfTokens(except: [
        'webhook/midtrans',
    ]);
        // Alias agar bisa dipakai di routes
        $middleware->alias([
            'role'      => EnsureRole::class,
            'lab.access' => EnsureLabAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
    
