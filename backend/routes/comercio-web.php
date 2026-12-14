<?php

use App\Http\Controllers\ComercioController as Comercio;
use App\Http\Controllers\ProductoController as Producto;
use Illuminate\Support\Facades\Route;

Route::get('/productos', [Producto::class, 'catalogo'])->name('productos.catalogo');
Route::get('/productos/{id}/imagen', [Producto::class, 'imagen'])->whereNumber('id')->name('productos.imagen');

Route::middleware('auth')->group(function () {
    Route::get('/carrito', [Comercio::class, 'carrito'])->name('comercio.carrito');
    Route::post('/carrito', [Comercio::class, 'actualizarCarrito'])->name('comercio.carrito.actualizar');
    Route::get('/mis-pedidos', [Comercio::class, 'pedidos'])->middleware('can:reservar-en-linea')->name('comercio.mis-pedidos');
    Route::post('/mis-pedidos', [Comercio::class, 'crearPedido'])->name('comercio.mis-pedidos.store');
    Route::get('/mis-pedidos/{pedido}/factura', [Comercio::class, 'factura'])->whereNumber('pedido')->middleware('can:reservar-en-linea')->name('comercio.factura');
    Route::get('/mis-pedidos/{pedido}', [Comercio::class, 'pedido'])->whereNumber('pedido')->middleware('can:reservar-en-linea')->name('comercio.mis-pedidos.show');
    Route::post('/mis-pedidos/{pedido}/cancelar', [Comercio::class, 'cambiarPedido'])->middleware('can:reservar-en-linea')->defaults('accion', 'cancelar')->name('comercio.mis-pedidos.cancelar');
    Route::get('/mis-reservaciones/factura/{venta}', [Comercio::class, 'facturaCita'])->whereNumber('venta')->middleware('can:reservar-en-linea')->name('comercio.factura-cita');
    Route::get('/comprobantes/{venta}', [Comercio::class, 'comprobante'])->name('comercio.comprobante');

    Route::prefix('admin')->group(function () {
        Route::get('/productos/papelera', [Producto::class, 'papelera'])->name('productos.papelera');
        Route::post('/productos/{id}/restaurar', [Producto::class, 'restaurar'])->whereNumber('id')->name('productos.restaurar');
        Route::post('/productos/{producto}/inventario', [Producto::class, 'ajustar'])->name('productos.ajustar');
        Route::resource('productos', Producto::class)->parameters(['productos' => 'producto']);
        Route::get('/pos', [Comercio::class, 'pos'])->name('comercio.pos');
        Route::get('/ventas', [Comercio::class, 'ventas'])->name('comercio.ventas');
        Route::get('/ventas/papelera', [Comercio::class, 'papelera'])->name('comercio.ventas.papelera');
        Route::post('/ventas', [Comercio::class, 'guardarVenta'])->name('comercio.ventas.store');
        Route::get('/ventas/{venta}', [Comercio::class, 'venta'])->middleware('can:operar,App\Models\Venta')->name('comercio.ventas.show');
        Route::get('/ventas/{venta}/edit', [Comercio::class, 'pos'])->name('comercio.ventas.edit');
        Route::put('/ventas/{venta}', [Comercio::class, 'guardarVenta'])->name('comercio.ventas.update');
        Route::delete('/ventas/{venta}', [Comercio::class, 'eliminar'])->name('comercio.ventas.delete');
        Route::post('/ventas/{id}/restaurar', [Comercio::class, 'restaurar'])->whereNumber('id')->name('comercio.ventas.restaurar');
        Route::post('/ventas/{venta}/cobrar', [Comercio::class, 'cobrarVenta'])->name('comercio.ventas.cobrar');
        Route::post('/ventas/{venta}/anular', [Comercio::class, 'anular'])->name('comercio.ventas.anular');
        Route::get('/pedidos', [Comercio::class, 'pedidos'])->middleware('can:operar,App\Models\Venta')->name('comercio.pedidos');
        Route::get('/pedidos/{pedido}', [Comercio::class, 'pedido'])->middleware('can:operar,App\Models\Venta')->name('comercio.pedidos.show');
        Route::delete('/pedidos/{pedido}', [Comercio::class, 'eliminarPedido'])->name('comercio.pedidos.delete');
        Route::post('/pedidos/{pedido}/cobrar', [Comercio::class, 'cobrarPedido'])->name('comercio.pedidos.cobrar');
        foreach (['preparar', 'cancelar'] as $accion) {
            Route::post('/pedidos/{pedido}/'.$accion, [Comercio::class, 'cambiarPedido'])->middleware('can:operar,App\Models\Venta')
                ->defaults('accion', $accion)->name('comercio.pedidos.'.$accion);
        }
    });
});
