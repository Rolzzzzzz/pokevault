<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Guests hitting a signed-in page go to the login screen,
        // signed-in users hitting login/register go to their vault.
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/vault');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
