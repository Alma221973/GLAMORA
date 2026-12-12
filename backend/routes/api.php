<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClienteController;
use App\Http\Controllers\Api\V1\EmpleadoController;
use App\Http\Controllers\Api\V1\ServicioController;
use App\Http\Controllers\AgendaEmpleadoController;
use App\Http\Controllers\ReservacionController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::middleware(['auth:sanctum', \App\Http\Middleware\AccesoVigente::class, 'throttle:api-authenticated'])->group(function () {
        Route::get('/cotizador', \App\Http\Controllers\CotizadorController::class)->name('cotizador');
        require __DIR__.'/comercio-api.php';
        require __DIR__.'/fidelidad-api.php';
        Route::middleware(\App\Http\Middleware\ProtegerNominas::class)
            ->group(function () {
                require __DIR__.'/nominas.php';
            });
        Route::patch('/clientes/{cliente}/vincular-reservaciones', [ReservacionController::class, 'vincularCliente'])
            ->whereNumber('cliente')->middleware(CheckAbilities::class.':reservaciones:escribir')
            ->name('reservaciones.vincular-cliente');
        Route::prefix('reservaciones')->name('reservaciones.')->where(['reservacion' => '[0-9]+'])->group(function () {
            Route::middleware(CheckAbilities::class.':reservaciones:administrar')->group(function () {
                Route::get('/papelera', [ReservacionController::class, 'papelera'])->name('papelera');
                Route::post('/{id}/restaurar', [ReservacionController::class, 'accion'])->whereNumber('id')->defaults('accion', 'restaurar')->name('restaurar');
                Route::delete('/{reservacion}', [ReservacionController::class, 'destroy'])->name('destroy');
            });
            Route::middleware(CheckAbilities::class.':reservaciones:leer')->group(function () {
                Route::get('/', [ReservacionController::class, 'index'])->name('index');
                Route::get('/calendario', [ReservacionController::class, 'calendario'])->name('calendario');
                Route::get('/{reservacion}', [ReservacionController::class, 'show'])->name('show');
            });
            Route::middleware(CheckAbilities::class.':reservaciones:escribir')->group(function () {
                Route::get('/opciones', [ReservacionController::class, 'opciones'])->name('opciones');
                Route::get('/disponibilidad', [ReservacionController::class, 'disponibles'])->name('disponibles');
                Route::post('/', [ReservacionController::class, 'store'])->name('store');
                Route::put('/{reservacion}', [ReservacionController::class, 'update'])->name('update');
                Route::post('/{reservacion}/reprogramar', [ReservacionController::class, 'update'])->name('reprogramar');
                foreach (['confirmar', 'cancelar', 'completar', 'no-asistio'] as $accion) {
                    Route::post("/{id}/{$accion}", [ReservacionController::class, 'accion'])
                        ->whereNumber('id')->defaults('accion', $accion)->name($accion);
                }
            });
        });
        Route::prefix('empleados/{empleado}/agenda')->name('empleados.agenda.')
            ->middleware(CheckAbilities::class.':reservaciones:administrar')->group(function () {
                Route::get('/', [AgendaEmpleadoController::class, 'show'])->name('show');
                Route::put('/servicios', [AgendaEmpleadoController::class, 'servicios'])->name('servicios');
                Route::post('/horarios', [AgendaEmpleadoController::class, 'horario'])->name('horario');
                Route::post('/ausencias', [AgendaEmpleadoController::class, 'ausencia'])->name('ausencia');
                Route::put('/horarios/{id}', [AgendaEmpleadoController::class, 'horario'])->whereNumber('id')->name('horario.actualizar');
                Route::put('/ausencias/{id}', [AgendaEmpleadoController::class, 'ausencia'])->whereNumber('id')->name('ausencia.actualizar');
                Route::delete('/{tipo}/{id}', [AgendaEmpleadoController::class, 'eliminar'])
                    ->whereIn('tipo', ['horarios', 'ausencias'])->whereNumber('id')->name('eliminar');
            });
        Route::get('/me', [AuthController::class, 'me'])
            ->middleware(CheckAbilities::class.':profile:read')->name('me');
        Route::get('/me/permisos', [AuthController::class, 'permisos'])
            ->middleware(CheckAbilities::class.':profile:read')->name('permisos');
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
