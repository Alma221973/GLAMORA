<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Web\ClienteController;
use App\Http\Controllers\Web\EmpleadoController;
use App\Http\Controllers\Web\ServicioController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/servicios', [ServicioController::class, 'catalogo'])->name('servicios.catalogo');
Route::get('/servicios/{servicio}/imagen', [ServicioController::class, 'imagen'])
    ->whereNumber('servicio')->name('servicios.imagen');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::view('/admin', 'admin.dashboard')->middleware('can:access-admin')->name('admin.dashboard');
    Route::prefix('admin')->group(function () {
        Route::get('clientes/papelera', [ClienteController::class, 'papelera'])->name('clientes.papelera');
        Route::post('clientes/{cliente}/restaurar', [ClienteController::class, 'restaurar'])
            ->whereNumber('cliente')->name('clientes.restaurar');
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
