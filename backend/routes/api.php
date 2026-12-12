<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClienteController;
use App\Http\Controllers\Api\V1\EmpleadoController;
use App\Http\Controllers\Api\V1\ServicioController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::middleware(['auth:sanctum', 'throttle:api-authenticated'])->group(function () {
        Route::get('/me', [AuthController::class, 'me'])
            ->middleware(CheckAbilities::class.':profile:read')->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware(CheckAbilities::class.':token:revoke')->name('logout');

        Route::prefix('clientes')->name('clientes.')->where(['cliente' => '[0-9]+'])->group(function () {
            Route::middleware(CheckAbilities::class.':clientes:administrar')->group(function () {
                Route::get('/papelera', [ClienteController::class, 'papelera'])->name('papelera');
                Route::post('/{cliente}/restaurar', [ClienteController::class, 'restaurar'])->name('restaurar');
                Route::delete('/{cliente}', [ClienteController::class, 'destroy'])->name('destroy');
            });

            Route::middleware(CheckAbilities::class.':clientes:leer')->group(function () {
                Route::get('/', [ClienteController::class, 'index'])->name('index');
                Route::get('/{cliente}', [ClienteController::class, 'show'])->name('show');
            });

            Route::middleware(CheckAbilities::class.':clientes:escribir')->group(function () {
                Route::post('/', [ClienteController::class, 'store'])->name('store');
                Route::put('/{cliente}', [ClienteController::class, 'update'])->name('update');
            });
        });

        Route::prefix('empleados')->name('empleados.')->where(['empleado' => '[0-9]+'])->group(function () {
            Route::middleware(CheckAbilities::class.':empleados:administrar')->group(function () {
                Route::get('/papelera', [EmpleadoController::class, 'papelera'])->name('papelera');
                Route::post('/{empleado}/restaurar', [EmpleadoController::class, 'restaurar'])->name('restaurar');
                Route::delete('/{empleado}', [EmpleadoController::class, 'destroy'])->name('destroy');
            });

            Route::middleware(CheckAbilities::class.':empleados:leer')->group(function () {
                Route::get('/', [EmpleadoController::class, 'index'])->name('index');
                Route::get('/{empleado}', [EmpleadoController::class, 'show'])->name('show');
            });

            Route::middleware(CheckAbilities::class.':empleados:escribir')->group(function () {
                Route::post('/', [EmpleadoController::class, 'store'])->name('store');
                Route::put('/{empleado}', [EmpleadoController::class, 'update'])->name('update');
            });
        });
        Route::prefix('servicios')->name('servicios.')->where(['servicio' => '[0-9]+'])->group(function () {
            Route::middleware(CheckAbilities::class.':servicios:administrar')->group(function () {
                Route::get('/papelera', [ServicioController::class, 'papelera'])->name('papelera');
                Route::post('/{servicio}/restaurar', [ServicioController::class, 'restaurar'])->name('restaurar');
                Route::delete('/{servicio}', [ServicioController::class, 'destroy'])->name('destroy');
            });
            Route::middleware(CheckAbilities::class.':servicios:leer')->group(function () {
                Route::get('/', [ServicioController::class, 'index'])->name('index');
                Route::get('/{servicio}', [ServicioController::class, 'show'])->name('show');
            });
            Route::middleware(CheckAbilities::class.':servicios:escribir')->group(function () {
                Route::post('/', [ServicioController::class, 'store'])->name('store');
                Route::put('/{servicio}', [ServicioController::class, 'update'])->name('update');
            });
        });
    });
});
