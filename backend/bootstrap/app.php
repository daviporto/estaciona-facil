<?php

use App\Exceptions\RegraDeNegocioException;
use App\Http\Middleware\AdminMiddleware;
use App\Services\Rotativo\RotativoIndisponivelException;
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
        $middleware->alias(['admin' => AdminMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (RegraDeNegocioException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'codigo' => $e->codigo,
            ], 422);
        });

        $exceptions->render(function (RotativoIndisponivelException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'codigo' => 'ROTATIVO_INDISPONIVEL',
            ], 502);
        });
    })->create();
