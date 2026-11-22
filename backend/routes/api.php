<?php

use App\Http\Controllers\Api\Admin\AreaController as AdminAreaController;
use App\Http\Controllers\Api\Admin\SessaoController as AdminSessaoController;
use App\Http\Controllers\Api\Admin\TransacaoController as AdminTransacaoController;
use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarteiraController;
use App\Http\Controllers\Api\NotificacaoController;
use App\Http\Controllers\Api\SessaoController;
use App\Http\Controllers\Api\VeiculoController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:auth');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:auth');

Route::get('/areas', [AreaController::class, 'index']);
Route::get('/areas/{area}', [AreaController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::apiResource('veiculos', VeiculoController::class);

    Route::get('/carteira', [CarteiraController::class, 'show']);
    Route::post('/carteira/recargas', [CarteiraController::class, 'recarregar']);
    Route::get('/carteira/transacoes', [CarteiraController::class, 'transacoes']);

    Route::get('/sessoes/atual', [SessaoController::class, 'atual']);
    Route::get('/sessoes', [SessaoController::class, 'index']);
    Route::post('/sessoes', [SessaoController::class, 'store']);
    Route::get('/sessoes/{sessao}', [SessaoController::class, 'show']);
    Route::patch('/sessoes/{sessao}', [SessaoController::class, 'update']);
    Route::post('/sessoes/{sessao}/renovar', [SessaoController::class, 'renovar']);
    Route::post('/sessoes/{sessao}/encerrar', [SessaoController::class, 'encerrar']);

    Route::get('/notificacoes', [NotificacaoController::class, 'index']);
    Route::patch('/notificacoes/{notificacao}/lida', [NotificacaoController::class, 'marcarLida']);
    Route::post('/notificacoes/ler-todas', [NotificacaoController::class, 'marcarTodas']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/areas', [AdminAreaController::class, 'index']);
    Route::post('/areas', [AdminAreaController::class, 'store']);
    Route::match(['put', 'patch'], '/areas/{area}', [AdminAreaController::class, 'update']);
    Route::delete('/areas/{area}', [AdminAreaController::class, 'destroy']);

    Route::get('/sessoes', [AdminSessaoController::class, 'index']);
    Route::get('/transacoes', [AdminTransacaoController::class, 'index']);
});
