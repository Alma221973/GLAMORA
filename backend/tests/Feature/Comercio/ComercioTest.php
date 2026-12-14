<?php

namespace Tests\Feature\Comercio;

use App\Actions\GestionarInventario;
use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\ComercioDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ComercioTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
    }

    public function test_product_catalog_images_filters_and_inventory_permissions(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $producto = ['sku' => 'SKU-01', 'nombre' => 'Champú', 'categoria' => 'Cabello', 'precio' => '250.00', 'estado' => 'activo'];
        $this->actingAs($admin)->get('/admin/productos/create')->assertOk();
        $bytes = file_get_contents(database_path('seeders/assets/servicios/tratamiento-capilar.jpg'));
        $foto = UploadedFile::fake()->createWithContent('champu.jpg', $bytes);
        $this->post('/admin/productos', $producto + ['imagen' => $foto])->assertRedirect();
        $p = Producto::sole();
        $this->assertSame('250.00', $p->precio);
        $this->get('/admin/productos/'.$p->id)->assertOk()->assertSee('Inventario');
        $this->get('/productos?q=Champ&categoria=Cabello')->assertOk()->assertSee('Champú')->assertSee('Agotado');
        $this->get(route('productos.imagen', $p->id))->assertOk();
        $entrada = ['tipo' => 'entrada', 'cantidad' => 4, 'clave_operacion' => (string) Str::uuid()];
        $this->post('/admin/productos/'.$p->id.'/inventario', $entrada)->assertRedirect();
        $this->post('/admin/productos/'.$p->id.'/inventario', $entrada)->assertRedirect();
        $this->assertSame(4, $p->fresh()->existencia);
        $this->assertDatabaseCount('movimientos_inventario', 1);
        $empleado = User::factory()->create(['role' => UserRole::Empleado]);
        $this->actingAs($empleado)->get('/admin/productos')->assertForbidden();
        $this->token($empleado, ['comercio:catalogo']);
        $this->getJson('/api/v1/catalogo/productos?disponibilidad=disponible')->assertOk()->assertJsonPath('data.0.disponible', 4)->assertJsonMissingPath('data.0.existencia');
        $this->postJson('/api/v1/productos', $producto)->assertForbidden();
    }

    public function test_retiro_exige_preparacion_cobro_unico_y_reversion(): void
    {
        [$admin,$cuenta,$cliente,$producto] = $this->recursos();
        $this->token($cuenta, ['comercio:pedir', 'comercio:leer']);
        $solicitud = ['clave_solicitud' => (string) Str::uuid(), 'items' => [['id' => $producto->id, 'cantidad' => 2]]];
        $this->postJson('/api/v1/pedidos', $solicitud)->assertCreated();
        $this->postJson('/api/v1/pedidos', $solicitud)->assertOk();
        $pedido = Pedido::sole();
        $this->assertSame('pendiente_retiro', $pedido->estado);
        $this->assertDatabaseCount('pagos', 0);
        $this->assertSame(2, $producto->fresh()->reservadas);
        $this->assertSame(2, $producto->fresh()->existencia);
        $this->postJson('/api/v1/pedidos', array_replace($solicitud, ['clave_solicitud' => (string) Str::uuid()]))->assertConflict();
        $otro = User::factory()->create(['role' => UserRole::Cliente]);
        Auth::shouldUse('web');
        $this->actingAs($admin);
        $otraFicha = Cliente::factory()->make();
        $otraFicha->user_id = $otro->id;
        $otraFicha->save();
        $this->token($otro, ['comercio:leer']);
        $this->getJson('/api/v1/pedidos/'.$pedido->id)->assertForbidden();
        $this->token($admin, ['comercio:operar', 'comercio:leer', 'comercio:administrar']);
        $rutaPedido = '/api/v1/pedidos/'.$pedido->id;
        $cobros = ['clave_solicitud' => (string) Str::uuid(), 'cobros' => [['metodo' => 'efectivo', 'monto' => '360.00']]];
        $this->postJson($rutaPedido.'/cobrar', $cobros)->assertConflict();
        $this->assertSame('pendiente_retiro', $pedido->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
        $this->postJson($rutaPedido.'/preparar')->assertOk();
        $this->postJson($rutaPedido.'/cobrar', [
            'clave_solicitud' => (string) Str::uuid(),
            'cobros' => [['metodo' => 'efectivo', 'monto' => '100.00'], ['metodo' => 'tarjeta', 'monto' => '260.00']],
        ])->assertUnprocessable();
        $this->postJson($rutaPedido.'/cancelar')->assertConflict();
        $this->assertSame(2, $producto->fresh()->reservadas);
        $this->postJson('/api/v1/pedidos/'.$pedido->id.'/cobrar', $cobros)->assertOk()->assertJsonPath('data.total', '360.00');
        $this->postJson('/api/v1/pedidos/'.$pedido->id.'/cobrar', $cobros)->assertOk();
        $this->assertSame(0, $producto->fresh()->existencia);
        $this->assertSame(0, $producto->fresh()->reservadas);
        $this->assertDatabaseCount('pagos', 1);
        $this->assertSame('recogido', $pedido->fresh()->estado);
        $venta = Venta::sole();
        $this->get('/comprobantes/'.$venta->id, ['Accept' => 'application/pdf'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/comprobantes/'.$venta->id.'?imprimir=1')->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="GLAMORA-venta-'.$venta->id.'.pdf"')
            ->assertSee('Total pagado', false);
        $rutaFactura = route('comercio.factura', $pedido);
        $this->actingAs($cuenta, 'web')->get('/mis-pedidos?grupo=recogidos')->assertOk()->assertSee($rutaFactura);
        $this->get($rutaFactura)->assertOk()->assertSee('Total pagado')->assertSee('360.00')->assertSee('Imprimir');
        $this->actingAs($otro, 'web')->get($rutaFactura)->assertForbidden();
        $this->token($admin, ['comercio:operar', 'comercio:leer', 'comercio:administrar']);
        $this->postJson('/api/v1/ventas/'.$venta->id.'/anular', ['motivo' => 'Devolución ficticia', 'devolver' => true, 'reversion_confirmada' => true])->assertOk();
        $this->assertSame(2, $producto->fresh()->existencia);
        $this->assertDatabaseCount('pagos', 2);
        $this->deleteJson('/api/v1/ventas/'.$venta->id)->assertConflict();
    }

    public function test_compra_desde_login_regresa_al_catalogo_solo_al_agregar(): void
    {
        [, $cuenta, , $producto] = $this->recursos();
        $ruta = '/comprar?producto='.$producto->id;
        $this->actingAs($cuenta)->get($ruta)->assertOk()->assertSee('name="volver_tienda"', false);
        $datos = ['producto_id' => $producto->id, 'agregar' => 1, 'volver_tienda' => 1];
        $this->from($ruta)->post('/carrito', $datos + ['cantidad' => 1001])->assertRedirect($ruta)->assertSessionHasErrors('cantidad');
        $this->post('/carrito', $datos + ['cantidad' => 1])->assertRedirect('/productos')
            ->assertSessionHas('carrito_glamora.'.$producto->id, 1);
        $this->get('/productos')->assertOk()->assertDontSee('name="volver_tienda"', false)->assertSee('1 en tu carrito');
    }

    public function test_carrito_actualiza_unidades_importes_y_eliminacion_sin_reservar_inventario(): void
    {
        [, $cuenta, , $producto] = $this->recursos();
        $datos = ['producto_id' => $producto->id];
        $this->actingAs($cuenta)->postJson('/carrito', $datos + ['cantidad' => 1, 'agregar' => 1])
            ->assertOk()->assertJsonPath('unidades', 1);
        $total = \App\Actions\GestionarComercio::importe(2 * \App\Actions\GestionarComercio::centavos($producto->precio));
        $this->postJson('/carrito', $datos + ['cantidad' => 2])
            ->assertOk()->assertJsonPath('unidades', 2)->assertJsonPath('total', $total);
        $this->get('/carrito')->assertOk()->assertSee('Eliminar')->assertSee($total);
        $this->postJson('/carrito', $datos + ['cantidad' => 0])
            ->assertOk()->assertJsonPath('unidades', 0)->assertJsonPath('total', '0.00');
        $this->assertSame(0, $producto->fresh()->reservadas);
    }

    public function test_blade_cart_cancel_release_and_pos_draft_workflow(): void
    {
        [$admin,$cuenta,$cliente,$producto] = $this->recursos();
        $this->actingAs($cuenta)->post('/carrito', ['producto_id' => $producto->id, 'cantidad' => 1])->assertRedirect();
        $this->get('/carrito')->assertOk()->assertSee('Pago al recoger');
        $this->post('/mis-pedidos', ['clave_solicitud' => (string) Str::uuid()])->assertRedirect();
        $pedido = Pedido::sole();
        $this->get('/mis-pedidos?'.http_build_query(['q' => $producto->nombre]))->assertOk()
            ->assertSee($producto->nombre)->assertSee('Buscar')->assertDontSee('Por página')->assertDontSee('Desde');
        $this->get('/mis-pedidos?q=zzzzzzz')->assertSee('No encontramos pedidos');
        $this->get('/mis-pedidos/'.$pedido->id)->assertOk()->assertSee('Pago pendiente al recoger')->assertSee('Mi pedido')->assertDontSee($pedido->referencia())->assertDontSee('Pedido #'.$pedido->id);
        $this->post('/mis-pedidos/'.$pedido->id.'/cancelar')->assertRedirect();
        $this->post('/mis-pedidos/'.$pedido->id.'/cancelar')->assertRedirect();
        $this->assertSame(0, $producto->fresh()->reservadas);
        $this->assertDatabaseCount('movimientos_inventario', 3);
        $this->actingAs($admin)->get('/admin/pos')->assertOk()->assertSee('Resumen de venta');
        $this->post('/admin/ventas', ['clave_solicitud' => (string) Str::uuid(),
            'items' => [['tipo' => 'producto', 'id' => $producto->id, 'cantidad' => 1]]])->assertRedirect();
        $venta = Venta::sole();
        $this->get('/admin/ventas/'.$venta->id)->assertOk()->assertSee('Confirmar cobro');
        $this->get('/admin/ventas/'.$venta->id.'/edit')->assertOk();
        $this->get('/admin/ventas?estado=borrador')->assertOk()->assertSee('L 180.00');
        $this->assertSame(2, $producto->fresh()->existencia);
    }

    public function test_demo_seeder_is_reproducible_and_preserves_history(): void
    {
        $admin = User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        $this->actingAs($admin);
        Cliente::factory()->create(['correo_contacto' => 'glamora-demo-01@example.test']);
        $this->seed(ComercioDemoSeeder::class);
        $this->seed(ComercioDemoSeeder::class);
        $this->assertDatabaseCount('productos', 20);
        $this->assertDatabaseCount('pedidos', 8);
        $this->assertDatabaseCount('ventas', 7);
        $this->assertDatabaseCount('pagos', 7);
    }

    public function test_product_catalog_shows_demo_photos_and_preserves_uploaded_images(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);

        $productos = collect(range(1, 20))->map(fn ($numero) => Producto::factory()->create([
            'sku' => sprintf('GL-DEMO-%02d', $numero),
        ]));
        $archivos = $productos->map->fotoDemostracion();
        $this->assertCount(20, $archivos->unique());
        $catalogo = $this->get('/productos')->assertOk()->assertDontSee('Foto ilustrativa')->getContent()
            .$this->get('/productos?page=2')->assertOk()->getContent();
        foreach ($productos as $producto) {
            $url = route('productos.imagen', $producto->id);
            $this->assertStringContainsString($url, $catalogo);
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        }

        $producto = $productos->first();
        $ruta = 'productos/00000000-0000-4000-8000-000000000001.jpg';
        Storage::disk('local')->put($ruta, 'archivo personalizado');
        $producto->imagen_ruta = $ruta;
        $producto->save();
        $this->assertNull($producto->fotoDemostracion());
        $this->assertSame('archivo personalizado', $this->get(route('productos.imagen', $producto->id))->streamedContent());
    }

    public function test_pos_preserves_snapshots_and_rejects_underpayment_and_history_edits(): void
    {
        [$admin,$cuenta,$cliente,$producto] = $this->recursos();
        $servicio = Servicio::factory()->create();
        $this->token($admin, ['comercio:operar', 'comercio:leer']);
        $cuerpo = ['clave_solicitud' => (string) Str::uuid(), 'items' => [
            ['tipo' => 'producto', 'id' => $producto->id, 'cantidad' => 1], ['tipo' => 'servicio', 'id' => $servicio->id, 'cantidad' => 1],
        ]];
        $this->postJson('/api/v1/ventas', $cuerpo)->assertCreated()->assertJsonPath('data.total', '530.00');
        $venta = Venta::sole();
        $producto->precio = '270.00';
        $producto->save();
        $this->putJson('/api/v1/ventas/'.$venta->id, ['items' => $cuerpo['items']])->assertOk()->assertJsonPath('data.total', '530.00');
        $clave = (string) Str::uuid();
        $cobrar = '/api/v1/ventas/'.$venta->id.'/cobrar';
        $this->postJson($cobrar, ['clave_solicitud' => $clave, 'cobros' => [['metodo' => 'efectivo', 'monto' => '500.00']]])->assertConflict();
        $this->assertDatabaseCount('pagos', 0);
        $this->assertSame(2, $producto->fresh()->existencia);
        $this->postJson($cobrar, ['clave_solicitud' => $clave, 'cobros' => [['metodo' => 'efectivo', 'monto' => '530.00']]])->assertOk();
        $this->assertSame(1, $producto->fresh()->existencia);
        $this->getJson('/api/v1/ventas/'.$venta->id.'/pagos?metodo=efectivo')->assertOk()->assertJsonPath('total', 1);
        $this->expectException(\LogicException::class);
        Pago::sole()->delete();
    }

    private function recursos(): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $cuenta = User::factory()->create(['role' => UserRole::Cliente]);
        $this->actingAs($admin);
        $cliente = Cliente::factory()->make();
        $cliente->user_id = $cuenta->id;
        $cliente->save();
        $producto = Producto::factory()->create();
        app(GestionarInventario::class)->ajustar($producto->id, ['tipo' => 'entrada', 'cantidad' => 2, 'clave_operacion' => (string) Str::uuid()]);

        return [$admin, $cuenta, $cliente, $producto];
    }

    private function token(User $usuario,array $capacidades): void
    {
        $token = $usuario->createToken('comercio',$capacidades)->plainTextToken;
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->withToken($token);
    }
}
