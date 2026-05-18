<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\EmpleadoController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\PedidoController as AdminPedidoController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Empleado\AuthController as EmpleadoAuthController;
use App\Http\Controllers\Empleado\PedidoController;
use App\Http\Controllers\FicheroController;
use Illuminate\Support\Facades\Route;

// ─── Rutas públicas ────────────────────────────────────────────────────────
Route::prefix('v1/public')->group(function () {
    Route::post('login', [EmpleadoAuthController::class, 'login']);
});

// ─── Rutas de administrador ────────────────────────────────────────────────
Route::prefix('v1/admin')->group(function () {
    Route::post('login', [AdminAuthController::class, 'login']);

    Route::middleware('auth.admin')->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout']);
        Route::get('me', [AdminAuthController::class, 'me']);

        // ─── Stats ─────────────────────────────────────────────────────────
        Route::get('stats', [StatsController::class, 'index']);

        // ─── Empleados ─────────────────────────────────────────────────────
        Route::get('empleados', [EmpleadoController::class, 'index']);
        Route::post('empleados', [EmpleadoController::class, 'store']);
        Route::get('empleados/{empleado}', [EmpleadoController::class, 'show']);
        Route::put('empleados/{empleado}', [EmpleadoController::class, 'update']);
        Route::delete('empleados/{empleado}', [EmpleadoController::class, 'destroy']);
        Route::patch('empleados/{empleado}/toggle-activo', [EmpleadoController::class, 'toggleActivo']);
        Route::get('empleados/{empleado}/pedidos', [AdminPedidoController::class, 'index']);
        Route::get('empleados/{empleado}/auditoria', [AdminPedidoController::class, 'auditoria']);

        // ─── Exportación ───────────────────────────────────────────────────
        Route::prefix('exportar')->group(function () {
            Route::get('pedidos/preview', [ExportController::class, 'preview']);
            Route::get('pedidos', [ExportController::class, 'pedidos']);
            Route::get('historial', [ExportController::class, 'historial']);
        });
    });
});

// ─── Rutas de empleado ─────────────────────────────────────────────────────
Route::prefix('v1/empleado')->middleware('auth.empleado')->group(function () {
    Route::post('logout', [EmpleadoAuthController::class, 'logout']);
    Route::get('me', [EmpleadoAuthController::class, 'me']);

    // ─── Pedidos ───────────────────────────────────────────────────────────
    Route::get('pedidos/stats', [PedidoController::class, 'stats']);
    Route::get('pedidos', [PedidoController::class, 'index']);
    Route::post('pedidos', [PedidoController::class, 'store']);
    Route::get('pedidos/{id}', [PedidoController::class, 'show']);
    Route::get('pedidos/{id}/estado', [PedidoController::class, 'estado']);
    Route::patch('pedidos/{id}/confirmar', [PedidoController::class, 'confirmar']);
    Route::delete('pedidos/{id}', [PedidoController::class, 'destroy']);
});

// ─── Ficheros (admin o empleado) ───────────────────────────────────────────
Route::prefix('v1/ficheros')->middleware('auth.any')->group(function () {
    Route::get('{id}/descargar', [FicheroController::class, 'descargar']);
    Route::get('{id}/ver', [FicheroController::class, 'ver']);
});
