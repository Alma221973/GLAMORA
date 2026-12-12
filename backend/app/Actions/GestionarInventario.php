<?php

namespace App\Actions;

use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarInventario
{
    public function bloquear(array $ids): Collection
    {
        $ids = array_values(array_unique($ids));
        $productos = Producto::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        if ($productos->count() !== count($ids)) {
            throw new ConflictHttpException('Uno de los productos ya no está disponible.');
        }

        return $productos;
    }

    public function ajustar(int $id, array $datos): Producto
    {
        return DB::transaction(function () use ($id, $datos) {
            $producto = $this->bloquear([$id])->get($id);
            if ($producto->trashed()) {
                throw new ConflictHttpException('Restaura el producto antes de ajustar sus existencias.');
            }
            $this->aplicar($producto, $datos['tipo'], (int) $datos['cantidad'], 0, $datos['clave_operacion'], motivo: $datos['motivo'] ?? null);

            return $producto;
        }, 3);
    }

    public function aplicar(Producto $producto, string $tipo, int $existencia, int $reservadas, string $clave, ?int $pedido = null, ?int $venta = null, ?string $motivo = null): void
    {
        $previo = $producto->movimientos()->withTrashed()->where('clave_operacion', $clave)->lockForUpdate()->first();
        if ($previo) {
            if ($previo->tipo !== $tipo || $previo->delta_existencia !== $existencia
                || $previo->delta_reservadas !== $reservadas || $previo->pedido_id !== $pedido
                || $previo->venta_id !== $venta || $previo->motivo !== $motivo) {
                throw new ConflictHttpException('La clave de inventario ya se usó con otros datos.');
            }

            return;
        }

        $saldo = $producto->existencia + $existencia;
        $apartado = $producto->reservadas + $reservadas;
        if ($saldo < 0 || $saldo > 4294967295 || $apartado < 0 || $apartado > $saldo) {
            throw new ConflictHttpException('Existencia disponible insuficiente para '.$producto->nombre.'.');
        }

        $producto->existencia = $saldo;
        $producto->reservadas = $apartado;
        $movimiento = $producto->movimientos()->make();
        $movimiento->forceFill([
            'tipo' => $tipo, 'delta_existencia' => $existencia, 'delta_reservadas' => $reservadas,
            'pedido_id' => $pedido, 'venta_id' => $venta, 'motivo' => $motivo, 'clave_operacion' => $clave,
        ]);
        if (! $producto->save() || ! $movimiento->save()) {
            throw new ConflictHttpException('No se pudo actualizar el inventario.');
        }
    }
}
