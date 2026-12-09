<?php

use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\MemberOnly;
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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trimStrings(except: ['sdp']);
        $middleware->alias(['admin' => AdminOnly::class, 'member' => MemberOnly::class]);
        $middleware->redirectUsersTo(fn () => route('home'));
    })->withExceptions(function (Exceptions $exceptions) {})->create();
