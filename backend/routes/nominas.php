<?php

use App\Http\Controllers\NominaController;
use Illuminate\Support\Facades\Route;

Route::prefix('nominas')->name('nominas.')->group(function () {
    Route::get('/', [NominaController::class, 'index'])->name('index');
    Route::post('/', [NominaController::class, 'store'])->name('store');
    Route::get('/papelera', [NominaController::class, 'papelera'])->name('papelera');
    Route::post('/papelera/{id}/restaurar', [NominaController::class, 'restaurar'])->whereNumber('id')->name('restaurar');

    Route::get('/condiciones', [NominaController::class, 'condiciones'])->name('condiciones');
    Route::post('/condiciones', [NominaController::class, 'guardarCondicion'])->name('condiciones.store');
    Route::get('/condiciones/{condicion}', [NominaController::class, 'verCondicion'])->whereNumber('condicion')->name('condiciones.show');
    Route::post('/condiciones/{condicion}/nueva-vigencia', [NominaController::class, 'guardarCondicion'])->whereNumber('condicion')->name('condiciones.vigencia');
    Route::patch('/condiciones/{condicion}', [NominaController::class, 'corregirCondicion'])->whereNumber('condicion')->name('condiciones.update');
    Route::delete('/condiciones/{condicion}', [NominaController::class, 'archivarCondicion'])->whereNumber('condicion')->name('condiciones.destroy');
    Route::post('/condiciones/{id}/restaurar', [NominaController::class, 'restaurarCondicion'])->whereNumber('id')->name('condiciones.restaurar');

    Route::get('/periodos', [NominaController::class, 'periodos'])->name('periodos');
    Route::post('/periodos', [NominaController::class, 'guardarPeriodo'])->name('periodos.store');
    Route::get('/periodos/{periodo}', [NominaController::class, 'verPeriodo'])->whereNumber('periodo')->name('periodos.show');
    Route::post('/periodos/{periodo}/cerrar', [NominaController::class, 'cerrarPeriodo'])->whereNumber('periodo')->name('periodos.cerrar');
    Route::delete('/periodos/{periodo}', [NominaController::class, 'archivarPeriodo'])->whereNumber('periodo')->name('periodos.destroy');
    Route::post('/periodos/{id}/restaurar', [NominaController::class, 'restaurarPeriodo'])->whereNumber('id')->name('periodos.restaurar');

    Route::get('/{nomina}', [NominaController::class, 'show'])->whereNumber('nomina')->name('show');
    Route::put('/{nomina}', [NominaController::class, 'update'])->whereNumber('nomina')->name('update');
    Route::delete('/{nomina}', [NominaController::class, 'destroy'])->whereNumber('nomina')->name('destroy');
    Route::get('/{nomina}/comprobante', [NominaController::class, 'comprobante'])->whereNumber('nomina')->name('comprobante');
    foreach (['aprobar', 'pagar', 'anular', 'sin-saldo'] as $accion) {
        Route::post('/{nomina}/'.$accion, [NominaController::class, 'accion'])
            ->whereNumber('nomina')->defaults('accion', $accion)->name($accion);
    }
});
