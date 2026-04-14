<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 1. Definisikan Alias (Punyamu yang sudah ada)
        $middleware->alias([
            'isAdministrator' => App\Http\Middleware\IsAdministrator::class,
            'IsVisitor' => App\Http\Middleware\IsVisitor::class,
            'isVendor' => App\Http\Middleware\IsVendor::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'payment/callback',
            'payment/callback/*'
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

?>