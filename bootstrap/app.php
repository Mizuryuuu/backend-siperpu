<?php

use App\Http\Middleware\CekRole;
use App\Http\Middleware\PaksaJson;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Semua request /api dianggap meminta JSON (header Accept jadi opsional).
        $middleware->api(prepend: [PaksaJson::class]);

        // Dipakai di routes/api.php, contoh: ->middleware('role:petugas')
        $middleware->alias([
            'role' => CekRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error pada /api/* dikembalikan sebagai JSON (bukan halaman HTML).
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
