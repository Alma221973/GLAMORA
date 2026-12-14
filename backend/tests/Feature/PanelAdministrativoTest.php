<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Reservacion;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelAdministrativoTest extends TestCase
{
    private function cuenta(string $nombre): User
    {
        $rol = (new Rol)->forceFill(['id' => 9, 'nombre' => $nombre, 'activo' => true, 'es_sistema' => true]);
        $usuario = (new User)->forceFill(['id' => 1, 'name' => 'Prueba', 'activo' => true]);
        $usuario->asignar($rol);

        return $usuario;
    }

    public function test_referencias_solo_coinciden_con_su_modulo(): void
    {
        foreach ([Cliente::class, Empleado::class, Servicio::class, Producto::class, Pedido::class, Venta::class, Reservacion::class] as $modelo) {
            $codigo = (new $modelo)->forceFill(['id' => 42])->referencia();
            $this->assertSame(42, $modelo::idDeReferencia(strtolower($codigo)));
            $this->assertNull($modelo::idDeReferencia($codigo.'%'));
        }
        $this->assertNull(Pedido::idDeReferencia('VTA-0042'));
        $this->assertNull(Cliente::idDeReferencia('CLI-0000'));
    }

    public function test_solo_administracion_ve_el_panel(): void
    {
        foreach (['recepcionista_cajero', 'empleado', 'cliente'] as $rol) {
            $this->actingAs($this->cuenta($rol))->get('/admin')->assertForbidden();
        }
    }

    public function test_panel_separa_estados_y_respeta_el_dia_de_honduras(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->travelTo(now('UTC')->setDate(2026, 12, 14)->setTime(2, 0));
        DB::statement("CREATE TEMP VIEW reservaciones AS
            SELECT 'pendiente' estado, '2026-12-13 06:00:00' inicio_at, NULL deleted_at
            UNION ALL SELECT 'confirmada', '2026-12-14 05:59:59', NULL
            UNION ALL SELECT 'confirmada', '2026-12-14 06:00:00', NULL
            UNION ALL SELECT 'cancelada', '2026-12-13 12:00:00', NULL");
        DB::statement("CREATE TEMP VIEW pedidos AS SELECT 'listo_retiro' estado, NULL deleted_at
            UNION ALL SELECT 'recogido', NULL");
        DB::statement("CREATE TEMP VIEW ventas AS SELECT 'borrador' estado, NULL deleted_at
            UNION ALL SELECT 'borrador', '2026-12-13' UNION ALL SELECT 'finalizada', NULL");

        $this->actingAs($this->cuenta('administrador'))->get('/admin')->assertOk()
            ->assertViewHas('citasHoy', 2)->assertViewHas('preparacion', 0)
            ->assertViewHas('retiro', 1)->assertViewHas('porCobrar', 1)
            ->assertSee('estado=listo_retiro')->assertSee('estado=borrador');
    }

    public function test_los_enlaces_del_cliente_filtran_sin_mezclar_ventas_ni_cajeros(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement("CREATE TEMP VIEW clientes AS SELECT 7 id, 'Ana' nombre, NULL deleted_at
            UNION ALL SELECT 8, 'Ana', NULL");
        DB::statement("CREATE TEMP VIEW ventas AS SELECT 21 id, 7 cliente_id, 'finalizada' estado,
            1 created_by, '2026-12-13 16:00:00' created_at, 100 total, NULL deleted_at
            UNION ALL SELECT 22, 8, 'finalizada', 1, '2026-12-13 16:00:00', 200, NULL
            UNION ALL SELECT 23, 7, 'finalizada', 2, '2026-12-13 16:00:00', 300, NULL");

        $this->actingAs($this->cuenta('recepcionista_cajero'))
            ->get('/admin/ventas?q=CLI-0007')->assertOk()
            ->assertSee('VTA-0021')->assertDontSee('VTA-0022')->assertDontSee('VTA-0023');
        $this->actingAs($this->cuenta('administrador'))
            ->get('/admin/ventas?q=VTA-0023')->assertOk()
            ->assertSee('VTA-0023')->assertDontSee('VTA-0021');
    }

    public function test_un_pedido_entregado_no_se_muestra_pagado_si_la_venta_se_anulo(): void
    {
        $pedido = (new Pedido)->forceFill(['estado' => 'recogido']);
        $venta = (new Venta)->forceFill(['estado' => 'finalizada']);
        $pedido->setRelation('venta', $venta);
        $this->assertSame('Entregado y pagado', $pedido->estadoEntrega());
        $venta->estado = 'anulada';
        $this->assertStringNotContainsString('pagado', $pedido->estadoEntrega());
    }
}
