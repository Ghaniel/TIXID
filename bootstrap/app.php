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
        //$middleware->alias : mendaftarkan middleware yang akan digunakan
        $middleware->alias([
            // 'nama' => alamat
            'isAdmin' => \App\Http\Middleware\isAdmin::Class,
            'isStaff' => \App\Http\Middleware\isStaff::Class,
            'isUser' => \App\Http\Middleware\isUser::Class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
