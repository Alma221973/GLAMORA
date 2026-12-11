<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::middleware(['auth:sanctum', 'throttle:api-authenticated'])->group(function () {
        Route::get('/me', [AuthController::class, 'me'])
            ->middleware(CheckAbilities::class.':profile:read')->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware(CheckAbilities::class.':token:revoke')->name('logout');
    });
});
