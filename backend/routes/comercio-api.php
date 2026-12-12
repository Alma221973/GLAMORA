<?php

use App\Http\Controllers\ComercioController as Comercio;
use App\Http\Controllers\ProductoController as Producto;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::middleware(CheckAbilities::class.':comercio:catalogo')->get('/catalogo/productos', [Producto::class, 'catalogo']);
Route::middleware(CheckAbilities::class.':comercio:operar')->group(function () {
    Route::get('/productos', [Producto::class, 'index']);
    Route::get('/productos/{producto}', [Producto::class, 'show'])->whereNumber('producto');
    Route::get('/ventas', [Comercio::class, 'ventas']);
    Route::post('/ventas', [Comercio::class, 'guardarVenta']);
    Route::put('/ventas/{venta}', [Comercio::class, 'guardarVenta'])->whereNumber('venta');
    Route::post('/ventas/{venta}/cobrar', [Comercio::class, 'cobrarVenta'])->whereNumber('venta');
    Route::post('/pedidos/{pedido}/cobrar', [Comercio::class, 'cobrarPedido'])->whereNumber('pedido');
    Route::post('/pedidos/{pedido}/preparar', [Comercio::class, 'cambiarPedido'])->whereNumber('pedido')->defaults('accion', 'preparar');
});
Route::middleware(CheckAbilities::class.':comercio:leer')->group(function () {
    Route::get('/pedidos', [Comercio::class, 'pedidos']);
    Route::get('/pedidos/{pedido}', [Comercio::class, 'pedido'])->whereNumber('pedido');
    Route::post('/pedidos/{pedido}/cancelar', [Comercio::class, 'cambiarPedido'])->whereNumber('pedido')->defaults('accion', 'cancelar');
    Route::get('/ventas/{venta}', [Comercio::class, 'venta'])->whereNumber('venta');
    Route::get('/ventas/{venta}/pagos', [Comercio::class, 'pagos'])->whereNumber('venta');
    Route::get('/ventas/{venta}/comprobante', [Comercio::class, 'comprobante'])->whereNumber('venta');
});
Route::middleware(CheckAbilities::class.':comercio:pedir')->post('/pedidos', [Comercio::class, 'crearPedido']);
Route::middleware(CheckAbilities::class.':comercio:administrar')->group(function () {
    Route::get('/productos/papelera', [Producto::class, 'papelera']);
    Route::post('/productos', [Producto::class, 'store']);
    Route::put('/productos/{producto}', [Producto::class, 'update'])->whereNumber('producto');
    Route::delete('/productos/{producto}', [Producto::class, 'destroy'])->whereNumber('producto');
    Route::post('/productos/{id}/restaurar', [Producto::class, 'restaurar'])->whereNumber('id');
    Route::get('/productos/{producto}/inventario', [Producto::class, 'movimientos'])->whereNumber('producto');
    Route::post('/productos/{producto}/inventario', [Producto::class, 'ajustar'])->whereNumber('producto');
    Route::get('/ventas/papelera', [Comercio::class, 'papelera']);
    Route::delete('/ventas/{venta}', [Comercio::class, 'eliminar'])->whereNumber('venta');
    Route::post('/ventas/{id}/restaurar', [Comercio::class, 'restaurar'])->whereNumber('id');
    Route::post('/ventas/{venta}/anular', [Comercio::class, 'anular'])->whereNumber('venta');
});
