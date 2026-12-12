<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Web\ClienteController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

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
    });
});
