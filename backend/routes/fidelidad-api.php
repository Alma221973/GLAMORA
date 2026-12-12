<?php

use App\Http\Controllers\FidelidadController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::middleware('cache.headers:private;no_store')->group(function () {
    Route::middleware(CheckAbilities::class.':fidelidad:propia')->group(function () {
        Route::get('/fidelidad', [FidelidadController::class, 'tarjeta']);
        Route::post('/valoraciones', [FidelidadController::class, 'valorar']);
    });
    Route::middleware(CheckAbilities::class.':fidelidad:caja')->group(function () {
        Route::get('/ventas/{venta}/beneficios', [FidelidadController::class, 'caja'])->whereNumber('venta');
        Route::post('/ventas/{venta}/beneficios/{accion}', [FidelidadController::class, 'beneficio'])
            ->whereNumber('venta')->whereIn('accion', ['canjear', 'cumpleanos', 'compensar']);
    });
    Route::middleware(CheckAbilities::class.':fidelidad:administrar')->group(function () {
        Route::get('/fidelidad/historial/{seccion?}', [FidelidadController::class, 'historial'])
            ->whereIn('seccion', ['movimientos', 'cumpleanos', 'valoraciones']);
        Route::patch('/valoraciones/{valoracion}', [FidelidadController::class, 'moderar'])->whereNumber('valoracion');
    });
});
