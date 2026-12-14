<?php

namespace App\Actions;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Reservacion;
use App\Models\Servicio;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarComercio
{
    public function __construct(private GestionarInventario $inventario, private GestionarFidelidad $fidelidad) {}

    public static function centavos(string $valor): int
    {
        [$entero, $decimal] = array_pad(explode('.', $valor, 2), 2, '');

        return (int) $entero * 100 + (int) str_pad($decimal, 2, '0');
    }

    public static function importe(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function total(array $lineas): string
    {
        $total = array_sum(array_map(fn ($l) => self::centavos($l['precio_unitario']) * $l['cantidad'], $lineas));
        if ($total < 1 || $total > 999999999999) {
            $this->conflicto('El total de la operación está fuera del rango permitido.');
        }

        return self::importe($total);
    }

    public function pedir(int $clienteId, array $items, string $clave): Pedido
    {
        return DB::transaction(function () use ($clienteId, $items, $clave) {
            Cliente::lockForUpdate()->findOrFail($clienteId);
            $huella = $this->huella($items);
            $pedido = Pedido::withTrashed()->where('cliente_id', $clienteId)
                ->where('clave_solicitud', $clave)->lockForUpdate()->first();
            if ($pedido) {
                $this->comprobarReintento($pedido, $huella);

                return $pedido;
            }

            $productos = $this->inventario->bloquear(array_column($items, 'id'));
            $lineas = [];
            foreach ($items as $item) {
                $producto = $productos->get($item['id']);
                $this->productoActivo($producto);
                $lineas[] = ['producto_id' => $producto->id, 'nombre_acordado' => $producto->nombre,
                    'precio_unitario' => $producto->precio, 'cantidad' => $item['cantidad']];
            }

            $pedido = new Pedido;
            $this->guardar($pedido, ['cliente_id' => $clienteId, 'estado' => 'pendiente_retiro',
                'total' => $this->total($lineas), 'clave_solicitud' => $clave, 'huella_solicitud' => $huella]);
            foreach ($lineas as $linea) {
                $this->guardar($pedido->detalles()->make(), $linea);
                $this->inventario->aplicar($productos->get($linea['producto_id']), 'apartado', 0, $linea['cantidad'],
                    Str::uuid()->toString(), pedido: $pedido->id);
            }

            return $pedido;
        }, 3);
    }

    public function cambiarPedido(int $id, string $estado): Pedido
    {
        return DB::transaction(function () use ($id, $estado) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            if ($pedido->estado === $estado) {
                return $pedido;
            }
            if (! in_array($pedido->estado, ['pendiente_retiro', 'listo_retiro'], true)) {
                $this->conflicto('El pedido ya se cerró.');
            }
            if ($pedido->estado === 'listo_retiro') {
                $this->conflicto('El pedido está listo para retirar y ya no se puede cancelar.');
            }
            if ($estado === 'cancelado') {
                $lineas = $pedido->detalles()->get();
                $productos = $this->inventario->bloquear($lineas->pluck('producto_id')->all());
                foreach ($lineas as $linea) {
                    $this->inventario->aplicar($productos->get($linea->producto_id), 'liberacion', 0, -$linea->cantidad,
                        Str::uuid()->toString(), pedido: $pedido->id);
                }
            }
            $this->guardar($pedido, ['estado' => $estado]);

            return $pedido;
        }, 3);
    }

    public function borrador(array $datos, ?Venta $venta = null): Venta
    {
        return DB::transaction(function () use ($datos, $venta) {
            $cliente = isset($datos['cliente_id']) ? Cliente::lockForUpdate()->findOrFail($datos['cliente_id']) : null;
            $cita = isset($datos['reservacion_id']) ? Reservacion::lockForUpdate()->findOrFail($datos['reservacion_id']) : null;
            $huella = $this->huella([$cliente?->id, $cita?->id, $datos['items'] ?? []]);
            if ($venta) {
                $venta = Venta::lockForUpdate()->findOrFail($venta->id);
                if ($venta->estado !== 'borrador') {
                    $this->conflicto('Solo se editan ventas en borrador.');
                }
            } else {
                $previa = Venta::withTrashed()->where('clave_solicitud', $datos['clave_solicitud'])->lockForUpdate()->first();
                if ($previa) {
                    if ($previa->created_by !== auth()->id()) {
                        $this->conflicto('La clave de venta ya fue utilizada.');
                    }
                    $this->comprobarReintento($previa, $huella);

                    return $previa;
                }
                $venta = new Venta;
            }

            if ($cita && ($cita->estado !== 'completada' || ($cliente && $cliente->id !== $cita->cliente_id)
                || Venta::withTrashed()->where('reservacion_id', $cita->id)->when($venta->exists, fn ($q) => $q->whereKeyNot($venta->id))->lockForUpdate()->first())) {
                $this->conflicto('La cita debe estar completada, pertenecer al cliente y no tener otra venta.');
            }

            if ($cita) {
                $servicios = collect($datos['items'] ?? [])->where('tipo', 'servicio')->pluck('id');
                if ($servicios->isNotEmpty() && $cita->detalles()->whereIn('servicio_id', $servicios)->exists()) {
                    $this->conflicto('Quita los servicios que ya están incluidos en la cita.');
                }
            }

            $lineas = $this->lineasVenta($datos['items'] ?? [], $cita, $venta->exists ? $venta : null);
            if (! $venta->exists) {
                $venta->forceFill(['clave_solicitud' => $datos['clave_solicitud'], 'huella_solicitud' => $huella, 'estado' => 'borrador']);
            }
            $this->guardar($venta, [
                'cliente_id' => $cita?->cliente_id ?? $cliente?->id, 'reservacion_id' => $cita?->id, 'total' => $this->total($lineas),
            ]);
            foreach ($venta->detalles()->get() as $detalle) {
                if (! $detalle->delete()) {
                    $this->conflicto('No se pudo actualizar un detalle del borrador.');
                }
            }
            foreach ($lineas as $linea) {
                $this->guardar($venta->detalles()->make(), $linea);
            }

            return $venta;
        }, 3);
    }

    private function lineasVenta(array $items, ?Reservacion $cita, ?Venta $venta): array
    {
        $historial = $venta?->detalles()->get()->keyBy(fn ($d) => $d->producto_id ? 'producto:'.$d->producto_id : 'servicio:'.$d->servicio_id);
        $lineas = [];
        foreach ($items as $item) {
            $esProducto = $item['tipo'] === 'producto';
            $oferta = ($esProducto ? Producto::query() : Servicio::query())->where('estado', 'activo')->find($item['id']);
            if (! $oferta) {
                $this->conflicto('Selecciona productos y servicios activos.');
            }
            $anterior = $historial?->get($item['tipo'].':'.$item['id']);
            $lineas[] = [($esProducto ? 'producto_id' : 'servicio_id') => $oferta->id,
                'nombre_acordado' => $anterior?->nombre_acordado ?? $oferta->nombre,
                'precio_unitario' => $anterior?->precio_unitario ?? $oferta->precio, 'cantidad' => $item['cantidad']];
        }
        if ($cita) {
            foreach ($cita->detalles()->with(['servicio' => fn ($q) => $q->withTrashed()])->orderBy('orden')->get() as $detalle) {
                $lineas[] = ['servicio_id' => $detalle->servicio_id, 'nombre_acordado' => $detalle->servicio->nombre,
                    'precio_unitario' => $detalle->precio_acordado, 'cantidad' => 1];
            }
        }

        return $lineas;
    }

    public function cobrar(int $id, bool $retiro, string $clave, array $cobros): Venta
    {
        return DB::transaction(function () use ($id, $retiro, $clave, $cobros) {
            $clienteId = $retiro ? Pedido::findOrFail($id)->cliente_id : Venta::findOrFail($id)->cliente_id;
            if ($clienteId !== null) {
                Cliente::withTrashed()->lockForUpdate()->findOrFail($clienteId);
            }
            $pedido = $retiro ? Pedido::lockForUpdate()->findOrFail($id) : null;
            $venta = $retiro ? $pedido->venta()->lockForUpdate()->first() : Venta::lockForUpdate()->findOrFail($id);
            if (($pedido ? $pedido->cliente_id : $venta->cliente_id) !== $clienteId) {
                $this->conflicto('El cliente de la venta cambió. Vuelve a intentar el cobro.');
            }
            if ($venta && ! auth()->user()->can('view', $venta)) {
                abort(403);
            }
            $huella = $this->huella($cobros);
            $clavePago = $this->claveDerivada($clave.'|1');
            if ($venta && $venta->estado !== 'borrador') {
                $pagos = $venta->pagos()->where('tipo', 'cobro')->orderBy('id')->lockForUpdate()->get();
                $anteriores = $pagos->map(fn ($p) => ['metodo' => $p->metodo, 'monto' => $p->monto])->all();
                if ($venta->estado === 'finalizada' && $pagos->first()?->clave_solicitud === $clavePago && $this->huella($anteriores) === $huella) {
                    return $venta;
                }
                $this->conflicto('La venta ya se cerró o se cobró con otra solicitud.');
            }
            if ($pedido && $pedido->estado !== 'listo_retiro') {
                $this->conflicto($pedido->estado === 'pendiente_retiro'
                    ? 'Marca el pedido como listo para recoger antes de cobrar.'
                    : 'El pedido ya no está disponible para cobro.');
            }
            if (count($cobros) !== 1) {
                $this->conflicto('Selecciona un solo método de pago.');
            }
            $total = $pedido?->total ?? $venta->total;
            if (array_sum(array_map(fn ($cobro) => self::centavos($cobro['monto']), $cobros)) !== self::centavos($total)) {
                $this->conflicto('El cobro debe coincidir con el total.');
            }

            $lineas = $pedido ? $pedido->detalles()->get() : $venta->detalles()->get();
            $cantidades = $lineas->whereNotNull('producto_id')->groupBy('producto_id')->map(fn ($grupo) => $grupo->sum('cantidad'));
            $productos = $this->inventario->bloquear($cantidades->keys()->all());
            if ($pedido) {
                $venta = new Venta;
                $venta->forceFill(['pedido_id' => $pedido->id, 'cliente_id' => $pedido->cliente_id,
                    'clave_solicitud' => $clave, 'huella_solicitud' => $huella, 'total' => $total]);
            }
            $this->guardar($venta, ['estado' => 'finalizada', 'vendida_at' => now()]);
            if ($pedido) {
                foreach ($lineas as $linea) {
                    $this->guardar($venta->detalles()->make(), $linea->only(['producto_id', 'nombre_acordado', 'cantidad', 'precio_unitario']));
                }
            }
            foreach ($cantidades as $productoId => $cantidad) {
                $producto = $productos->get($productoId);
                if (! $retiro) {
                    $this->productoActivo($producto);
                }
                $this->inventario->aplicar($producto, 'venta', -$cantidad, $retiro ? -$cantidad : 0,
                    $clave, venta: $venta->id);
            }
            foreach ($cobros as $i => $cobro) {
                $this->guardar($venta->pagos()->make(), $cobro + ['tipo' => 'cobro', 'registrado_at' => now(),
                    'clave_solicitud' => $this->claveDerivada($clave.'|'.($i + 1))]);
            }
            if ($pedido) {
                $this->guardar($pedido, ['estado' => 'recogido']);
            }
            $this->fidelidad->acreditar($venta);

            return $venta;
        }, 3);
    }

    public function anular(int $id, string $motivo, bool $devolver): Venta
    {
        return DB::transaction(function () use ($id, $motivo, $devolver) {
            $clienteId = Venta::findOrFail($id)->cliente_id;
            if ($clienteId !== null) {
                Cliente::withTrashed()->lockForUpdate()->findOrFail($clienteId);
            }
            $venta = Venta::lockForUpdate()->findOrFail($id);
            if ($venta->cliente_id !== $clienteId) {
                $this->conflicto('El cliente de la venta cambió. Vuelve a intentar la anulación.');
            }
            if ($venta->estado !== 'finalizada') {
                $this->conflicto('Solo se anulan ventas finalizadas.');
            }
            $pagos = $venta->pagos()->where('tipo', 'cobro')->lockForUpdate()->get();
            foreach ($pagos as $pago) {
                $this->guardar($venta->pagos()->make(), ['metodo' => $pago->metodo, 'monto' => $pago->monto,
                    'tipo' => 'reversion', 'pago_origen_id' => $pago->id, 'registrado_at' => now(),
                    'clave_solicitud' => Str::uuid()->toString()]);
            }
            if ($devolver) {
                $cantidades = $venta->detalles()->whereNotNull('producto_id')->get()->groupBy('producto_id')->map(fn ($grupo) => $grupo->sum('cantidad'));
                $productos = $this->inventario->bloquear($cantidades->keys()->all());
                foreach ($cantidades as $idProducto => $cantidad) {
                    $this->inventario->aplicar($productos->get($idProducto), 'devolucion', $cantidad, 0,
                        Str::uuid()->toString(), venta: $venta->id, motivo: $motivo);
                }
            }
            $this->guardar($venta, ['estado' => 'anulada', 'motivo_anulacion' => $motivo]);
            $this->fidelidad->alAnular($venta);

            return $venta;
        }, 3);
    }

    public function archivarPedidoCancelado(int $id): void
    {
        DB::transaction(function () use ($id) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            if ($pedido->estado !== 'cancelado' || ! $pedido->delete()) {
                $this->conflicto('Solo se pueden eliminar pedidos cancelados.');
            }
        }, 3);
    }

    public function papelera(int $id, bool $restaurar): void
    {
        DB::transaction(function () use ($id, $restaurar) {
            $venta = ($restaurar ? Venta::onlyTrashed() : Venta::query())->lockForUpdate()->findOrFail($id);
            if (! in_array($venta->estado, ['borrador', 'anulada'], true) || ! ($restaurar ? $venta->restore() : $venta->delete())) {
                $this->conflicto('Solo se pueden archivar o restaurar ventas pendientes de cobro o anuladas.');
            }
        }, 3);
    }

    private function claveDerivada(string $clave): string
    {
        $h = hash('sha256', $clave);

        return substr($h, 0, 8).'-'.substr($h, 8, 4).'-4'.substr($h, 13, 3).'-8'.substr($h, 17, 3).'-'.substr($h, 20, 12);
    }

    private function huella(array $datos): string
    {
        return hash('sha256', json_encode($datos, JSON_THROW_ON_ERROR));
    }

    private function comprobarReintento($registro, string $huella): void
    {
        if ($registro->trashed() || $registro->huella_solicitud !== $huella) {
            $this->conflicto('La clave de solicitud ya se utilizó con otros datos.');
        }
    }

    private function productoActivo(Producto $producto): void
    {
        if ($producto->trashed() || $producto->estado !== 'activo') {
            $this->conflicto('El producto ya no está activo.');
        }
    }

    private function guardar($registro, array $atributos): void
    {
        if (! $registro->forceFill($atributos)->save()) {
            $this->conflicto('No se pudo completar la operación.');
        }
    }

    private function conflicto(string $mensaje): never
    {
        throw new ConflictHttpException($mensaje);
    }
}
