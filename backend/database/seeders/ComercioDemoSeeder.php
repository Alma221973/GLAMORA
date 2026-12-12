<?php

namespace Database\Seeders;

use App\Actions\GestionarComercio;
use App\Actions\GestionarInventario;
use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Database\Factories\ProductoFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ComercioDemoSeeder extends Seeder
{
    public function run(GestionarInventario $inventario, GestionarComercio $comercio): void
    {
        $db = DB::connection();
        $local = app()->isLocal() && $db->getDriverName() === 'mysql' && $db->getDatabaseName() === 'glamora'
            && $db->getConfig('host') === '127.0.0.1' && (int) $db->getConfig('port') === 3307;
        $test = app()->runningUnitTests() && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:';
        if (! $local && ! $test) {
            throw new RuntimeException('Usa exclusivamente MySQL glamora local o SQLite en memoria.');
        }

        $guard = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $usuario = $web->user();
        try {
            $db->transaction(function () use ($web, $inventario, $comercio) {
                $actor = User::where('email', 'admin@glamora.test')->where('role', UserRole::Administrador->value)->lockForUpdate()->firstOrFail();
                $cliente = Cliente::where('correo_contacto', 'glamora-demo-01@example.test')->whereNull('user_id')->sole();
                Auth::shouldUse('web');
                $web->setUser($actor);
                $nombres = [
                    'Champú hidratante', 'Acondicionador ligero', 'Mascarilla nutritiva', 'Sérum capilar', 'Protector térmico',
                    'Crema de peinado', 'Aceite de puntas', 'Cepillo de acabado', 'Esmalte rosa nude', 'Esmalte café suave',
                    'Base fortalecedora', 'Aceite para cutícula', 'Lima de uñas', 'Brillo protector', 'Crema de manos',
                    'Agua micelar', 'Gel limpiador facial', 'Mascarilla facial', 'Bruma hidratante', 'Bálsamo labial',
                ];
                $fichas = [];
                foreach ($nombres as $i => $nombre) {
                    $sku = sprintf('GL-DEMO-%02d', $i + 1);
                    $producto = Producto::withTrashed()->where('sku', $sku)->lockForUpdate()->first();
                    if (! $producto) {
                        $producto = ProductoFactory::new()->create(['sku' => $sku, 'nombre' => $nombre,
                            'categoria' => $i < 8 ? 'Cabello' : ($i < 15 ? 'Uñas' : 'Cuidado facial'), 'precio' => (string) (150 + 10 * $i).'.00']);
                        $inventario->ajustar($producto->id, ['tipo' => 'entrada', 'cantidad' => 18, 'clave_operacion' => sprintf('3c590170-a828-4405-8901-%012d', $i + 1)]);
                    }
                    $fichas[] = $producto;
                }
                foreach (range(1, 15) as $i) {
                    $clave = sprintf('3c590170-a828-4405-8902-%012d', $i);
                    if (Pedido::withTrashed()->where('cliente_id', $cliente->id)->where('clave_solicitud', $clave)->exists()
                        || Venta::withTrashed()->where('clave_solicitud', $clave)->exists()) {
                        continue;
                    }
                    $producto = $fichas[$i - 1];
                    if ($producto->trashed() || $producto->estado !== 'activo') {
                        throw new RuntimeException('El producto ficticio '.$producto->sku.' no está activo.');
                    }
                    $items = [['tipo' => 'producto', 'id' => $producto->id, 'cantidad' => 1]];
                    if ($i <= 8) {
                        $comercio->pedir($cliente->id, $items, $clave);
                    } else {
                        $venta = $comercio->borrador(['cliente_id' => $cliente->id, 'clave_solicitud' => $clave, 'items' => $items]);
                        $comercio->cobrar($venta->id, false, sprintf('3c590170-a828-4405-8903-%012d', $i), [['metodo' => 'efectivo', 'monto' => $venta->total]]);
                    }
                }
            });
        } finally {
            $usuario ? $web->setUser($usuario) : $web->forgetUser();
            Auth::shouldUse($guard);
        }
    }
}
