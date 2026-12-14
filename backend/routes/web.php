<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AccesoController;
use App\Http\Controllers\AgendaEmpleadoController;
use App\Http\Controllers\ReservacionController;
use App\Http\Controllers\Web\ClienteController;
use App\Http\Controllers\Web\EmpleadoController;
use App\Http\Controllers\Web\ServicioController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => match (true) {
    auth()->user()?->can('reservar-en-linea') === true => to_route('cuenta'),
    auth()->user()?->can('trabajo') === true => to_route('trabajo'),
    default => view('home'),
})->name('home');
Route::middleware(['auth', 'can:reservar-en-linea'])->group(function () {
    Route::get('/cotizador', \App\Http\Controllers\CotizadorController::class)->name('cotizador');
    Route::post('/cotizador', \App\Http\Controllers\CotizadorController::class)->name('cotizador.guardar');
    Route::get('/comprar', [\App\Http\Controllers\ProductoController::class, 'catalogo'])->name('comprar');
    Route::get('/mi-cuenta', [ReservacionController::class, 'cuenta'])->middleware('cache.headers:private;no_store')->name('cuenta');
    Route::get('/mi-perfil', [ReservacionController::class, 'cuenta'])->middleware('cache.headers:private;no_store')->name('perfil');
    Route::get('/mi-perfil/foto', [AuthenticatedSessionController::class, 'foto'])->name('perfil.foto');
    Route::put('/mi-perfil', [AuthenticatedSessionController::class, 'perfil'])->name('perfil.actualizar');
});
require __DIR__.'/comercio-web.php';
require __DIR__.'/fidelidad-web.php';

Route::prefix('admin')->middleware(['auth', \App\Http\Middleware\ProtegerNominas::class])->group(function () {
    require __DIR__.'/nominas.php';
    Route::get('/nominas/crear', [\App\Http\Controllers\NominaController::class, 'create'])->name('nominas.create');
    Route::get('/nominas/{nomina}/editar', [\App\Http\Controllers\NominaController::class, 'edit'])->whereNumber('nomina')->name('nominas.edit');
});
Route::get('/servicios', [ServicioController::class, 'catalogo'])->name('servicios.catalogo');
Route::get('/servicios/{servicio}/imagen', [ServicioController::class, 'imagen'])
    ->whereNumber('servicio')->name('servicios.imagen');

Route::middleware('guest')->group(function () {
    Route::view('/registro', 'auth.registro')->name('registro');
    Route::post('/registro', [AuthenticatedSessionController::class, 'registrar'])
        ->middleware('throttle:6,1')->name('registro.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::prefix('admin/usuarios')->name('acceso.')->middleware(['can:access-admin', 'cache.headers:private;no_store'])
        ->controller(AccesoController::class)->group(function () {
            Route::get('/', 'usuarios')->name('usuarios');
            Route::get('crear', 'usuario')->name('crear');
            Route::post('/', 'guardarUsuario')->name('guardar');
            Route::get('{usuario}/editar', 'usuario')->whereNumber('usuario')->name('editar');
            Route::put('{usuario}', 'guardarUsuario')->whereNumber('usuario')->name('actualizar');
            Route::get('roles', 'roles')->name('roles');
            Route::get('roles/crear', 'rol')->name('roles.crear');
            Route::post('roles', 'guardarRol')->name('roles.guardar');
            Route::get('roles/{rol}', 'consultarRol')->name('roles.show');
            Route::get('roles/{rol}/editar', 'rol')->name('roles.editar');
            Route::put('roles/{rol}', 'guardarRol')->name('roles.actualizar');
            Route::delete('roles/{rol}', 'eliminar')->name('roles.eliminar');
            Route::get('historial', 'historial')->name('historial');
        });
    Route::middleware('can:reservar-en-linea')->group(function () {
        Route::get('/reservar', [ReservacionController::class, 'create'])->name('reservaciones.online');
        Route::get('/reservar/disponibilidad', [ReservacionController::class, 'disponibles'])->name('reservaciones.online.disponibles');
        Route::post('/reservar', [ReservacionController::class, 'store'])->name('reservaciones.online.store');
        Route::get('/mis-reservaciones', [ReservacionController::class, 'index'])->name('reservaciones.mias');
        Route::get('/mis-reservaciones/{reservacion}', [ReservacionController::class, 'show'])->name('reservaciones.mias.show');
        Route::get('/mis-reservaciones/{reservacion}/editar', [ReservacionController::class, 'edit'])->name('reservaciones.mias.edit');
        Route::put('/mis-reservaciones/{reservacion}', [ReservacionController::class, 'update'])->name('reservaciones.mias.update');
        Route::post('/mis-reservaciones/{id}/cancelar', [ReservacionController::class, 'accion'])->whereNumber('id')->defaults('accion', 'cancelar')->name('reservaciones.mias.cancelar');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/admin', \App\Http\Controllers\Web\PanelController::class)->middleware('can:access-admin')->name('admin.dashboard');
    Route::get('/mi-trabajo', \App\Http\Controllers\Web\PanelController::class)
        ->middleware(['can:trabajo', 'cache.headers:private;no_store'])->name('trabajo');
    Route::prefix('admin')->group(function () {
        Route::patch('clientes/{cliente}/vincular-reservaciones', [ReservacionController::class, 'vincularCliente'])
            ->whereNumber('cliente')->name('reservaciones.vincular-cliente');
        Route::middleware('can:ver-agenda-interna')->group(function () {
            Route::get('reservaciones/calendario', [ReservacionController::class, 'calendario'])->name('reservaciones.calendario');
            Route::get('reservaciones/disponibilidad', [ReservacionController::class, 'disponibles'])->name('reservaciones.disponibles');
            Route::get('reservaciones/papelera', [ReservacionController::class, 'papelera'])->name('reservaciones.papelera');
            foreach (['confirmar', 'cancelar', 'completar', 'no-asistio', 'restaurar'] as $accion) {
                Route::post("reservaciones/{id}/{$accion}", [ReservacionController::class, 'accion'])
                    ->whereNumber('id')->defaults('accion', $accion)->name("reservaciones.{$accion}");
            }
            Route::resource('reservaciones', ReservacionController::class)->parameters(['reservaciones' => 'reservacion']);
        });

        Route::prefix('empleados/{empleado}/agenda')->name('empleados.agenda.')->group(function () {
            Route::get('/', [AgendaEmpleadoController::class, 'show'])->name('show');
            Route::put('/servicios', [AgendaEmpleadoController::class, 'servicios'])->name('servicios');
            Route::post('/horarios', [AgendaEmpleadoController::class, 'horario'])->name('horario');
            Route::post('/ausencias', [AgendaEmpleadoController::class, 'ausencia'])->name('ausencia');
            Route::put('/horarios/{id}', [AgendaEmpleadoController::class, 'horario'])->whereNumber('id')->name('horario.actualizar');
            Route::put('/ausencias/{id}', [AgendaEmpleadoController::class, 'ausencia'])->whereNumber('id')->name('ausencia.actualizar');
            Route::delete('/{tipo}/{id}', [AgendaEmpleadoController::class, 'eliminar'])
                ->whereIn('tipo', ['horarios', 'ausencias'])->whereNumber('id')->name('eliminar');
        });
        Route::get('clientes/papelera', [ClienteController::class, 'papelera'])->name('clientes.papelera');
        Route::post('clientes/{cliente}/restaurar', [ClienteController::class, 'restaurar'])
            ->whereNumber('cliente')->name('clientes.restaurar');
        Route::get('clientes/{cliente}/foto', [ClienteController::class, 'foto'])->name('clientes.foto');
        Route::resource('clientes', ClienteController::class)->parameters(['clientes' => 'cliente']);
        Route::get('empleados/papelera', [EmpleadoController::class, 'papelera'])->name('empleados.papelera');
        Route::post('empleados/{empleado}/restaurar', [EmpleadoController::class, 'restaurar'])
            ->whereNumber('empleado')->name('empleados.restaurar');
        Route::resource('empleados', EmpleadoController::class)->parameters(['empleados' => 'empleado']);
        Route::get('servicios/papelera', [ServicioController::class, 'papelera'])->name('servicios.papelera');
        Route::post('servicios/{servicio}/restaurar', [ServicioController::class, 'restaurar'])
            ->whereNumber('servicio')->name('servicios.restaurar');
        Route::resource('servicios', ServicioController::class)->parameters(['servicios' => 'servicio']);
    });
});
