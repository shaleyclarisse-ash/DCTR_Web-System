<?php

use App\Http\Middleware\RejectRememberedLogin;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\Workspace;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [RejectRememberedLogin::class, AuthenticateSession::class, Workspace::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, RejectRememberedLogin::class);
        // Route middleware alias used in routes/web.php  ->  role:admin,teacher
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
