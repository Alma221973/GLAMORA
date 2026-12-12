<?php

use App\Http\Controllers\FidelidadController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function () {
    Route::get('/mi-fidelidad', [FidelidadController::class, 'tarjeta'])->name('fidelidad.tarjeta');
    Route::post('/mi-fidelidad/valoraciones', [FidelidadController::class, 'valorar'])->middleware('throttle:10,1')->name('fidelidad.valorar');
    Route::get('/admin/fidelidad/{seccion?}', [FidelidadController::class, 'historial'])
        ->whereIn('seccion', ['movimientos', 'cumpleanos', 'valoraciones'])->name('fidelidad.historial');
    Route::patch('/admin/fidelidad/valoraciones/{valoracion}', [FidelidadController::class, 'moderar'])->whereNumber('valoracion')->name('fidelidad.moderar');
    Route::get('/admin/ventas/{venta}/beneficios', [FidelidadController::class, 'caja'])->whereNumber('venta')->name('fidelidad.caja');
    Route::post('/admin/ventas/{venta}/beneficios/{accion}', [FidelidadController::class, 'beneficio'])
        ->whereNumber('venta')->whereIn('accion', ['canjear', 'cumpleanos', 'compensar'])->name('fidelidad.beneficio');
});
