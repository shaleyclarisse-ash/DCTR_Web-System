<?php

use App\Http\Middleware\EnforceInactivityTimeout;
use App\Http\Middleware\Workspace;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
        $middleware->web(append: [EnforceInactivityTimeout::class, \Illuminate\Session\Middleware\AuthenticateSession::class, Workspace::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnforceInactivityTimeout::class);
        // Route middleware alias used in routes/web.php  ->  role:admin,teacher
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
