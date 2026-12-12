<?php

namespace App\Actions;

use App\Models\Cliente;
use App\Models\MovimientoFidelidad;
use App\Models\UsoBeneficioCumpleanos;
use App\Models\Venta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarFidelidad
{
    public function acreditar(Venta $venta): void
    {
        if ($venta->cliente_id === null || ! $this->desdeActivacion($venta)) {
            return;
        }

        if (! $this->cobroCompleto($venta)) {
            return;
        }

        $puntos = intdiv(GestionarComercio::centavos($venta->total), config('fidelidad.centavos_por_punto'));
        if ($puntos > 0 && ! $this->buscar($venta, 'acreditacion')) {
            $this->registrar($venta, 'acreditacion', $puntos);
        }
    }

    public function alAnular(Venta $venta): void
    {
        if ($origen = $this->buscar($venta, 'acreditacion')) {
            $this->revertir($venta, 'reversion_acreditacion', $origen);
        }

        $uso = UsoBeneficioCumpleanos::where('venta_id', $venta->id)->lockForUpdate()->first();
        if ($uso?->estado === 'usado') {
            $uso->estado = 'anulado';
            $uso->saveOrFail();
        }
    }

    public function saldo(Cliente $cliente): array
    {
        $movimientos = MovimientoFidelidad::withTrashed()->where('cliente_id', $cliente->id)
            ->selectRaw('SUM(puntos) AS historico, SUM(CASE WHEN tipo = ? THEN puntos ELSE 0 END) AS acumulado', ['acreditacion'])->first();
        $historico = (int) $movimientos->historico;

        return [
            'historico' => $historico,
            'disponible' => max(0, $historico),
            'por_compensar' => max(0, -$historico),
            'acumulado' => (int) $movimientos->acumulado,
        ];
    }

    public function cumpleanos(Cliente $cliente): array
    {
        $local = now('America/Tegucigalpa');
        $mes = $cliente->fecha_nacimiento?->month === $local->month;
        $usado = UsoBeneficioCumpleanos::withTrashed()->where('cliente_id', $cliente->id)->where('anio', $local->year)->exists();

        return [
            'saludo' => $mes ? '¡Feliz cumpleaños, '.$cliente->nombre.'!' : null,
            'disponible' => $mes && config('fidelidad.cumpleanos.activo') && ! $usado,
            'beneficio' => config('fidelidad.cumpleanos.nombre'),
        ];
    }

    public function canjear(Venta $venta, string $codigo): MovimientoFidelidad
    {
        return $this->conVenta($venta, function (Venta $actual, Cliente $cliente) use ($codigo) {
            if ($previo = $this->buscar($actual, 'canje')) {
                if ($previo->beneficio_codigo === $codigo && ! $this->buscar($actual, 'reversion_canje')) {
                    return $previo;
                }
                $this->conflicto('Esta venta ya tiene un canje registrado.');
            }
            $beneficio = config('fidelidad.beneficios.'.$codigo);
            $saldo = MovimientoFidelidad::withTrashed()->where('cliente_id', $cliente->id)
                ->lockForUpdate()->get(['puntos'])->sum('puntos');
            if (! $beneficio || $saldo < $beneficio['puntos']) {
                $this->conflicto('El cliente no tiene puntos suficientes para ese beneficio.');
            }

            return $this->registrar($actual, 'canje', -$beneficio['puntos'], [
                'beneficio_codigo' => $codigo, 'beneficio_nombre' => $beneficio['nombre'],
            ]);
        });
    }

    public function usarCumpleanos(Venta $venta): UsoBeneficioCumpleanos
    {
        return $this->conVenta($venta, function (Venta $actual, Cliente $cliente) {
            if ($previo = UsoBeneficioCumpleanos::withTrashed()->where('venta_id', $actual->id)->lockForUpdate()->first()) {
                return $previo;
            }

            $ahora = now('America/Tegucigalpa');
            $beneficio = config('fidelidad.cumpleanos');
            if (! $beneficio['activo'] || $cliente->fecha_nacimiento?->month !== $ahora->month
                || UsoBeneficioCumpleanos::withTrashed()->where('cliente_id', $cliente->id)->where('anio', $ahora->year)->lockForUpdate()->first()) {
                $this->conflicto('El beneficio de cumpleaños no está disponible este año o fuera de su mes.');
            }

            $uso = (new UsoBeneficioCumpleanos)->forceFill([
                'cliente_id' => $cliente->id, 'venta_id' => $actual->id, 'anio' => $ahora->year,
                'beneficio_codigo' => $beneficio['codigo'], 'beneficio_nombre' => $beneficio['nombre'], 'usado_at' => $ahora->utc(),
            ]);
            $uso->saveOrFail();

            return $uso;
        });
    }

    public function compensarCanje(Venta $venta): MovimientoFidelidad
    {
        return $this->conVenta($venta, function (Venta $actual) {
            $origen = $this->buscar($actual, 'canje');
            if (! $origen) {
                $this->conflicto('La venta no tiene un canje que compensar.');
            }

            return $this->revertir($actual, 'reversion_canje', $origen);
        }, anulada: true);
    }

    private function conVenta(Venta $venta, callable $operacion, bool $anulada = false): mixed
    {
        return DB::transaction(function () use ($venta, $operacion, $anulada) {
            $cliente = Cliente::lockForUpdate()->find($venta->cliente_id);
            $actual = Venta::lockForUpdate()->findOrFail($venta->id);
            if (! $cliente || $actual->cliente_id !== $cliente->id
                || $actual->estado !== ($anulada ? 'anulada' : 'finalizada') || ! $this->desdeActivacion($actual)
                || (! $anulada && ! $this->cobroCompleto($actual))) {
                $this->conflicto('La venta debe estar vinculada a un cliente y tener el estado requerido por el programa.');
            }

            return $operacion($actual, $cliente);
        }, 3);
    }

    private function desdeActivacion(Venta $venta): bool
    {
        return $venta->vendida_at !== null && $venta->vendida_at->gte(CarbonImmutable::parse(config('fidelidad.activacion_utc'), 'UTC'));
    }

    private function cobroCompleto(Venta $venta): bool
    {
        $pagos = $venta->pagos()->lockForUpdate()->get();
        $cobrado = $pagos->where('tipo', 'cobro')->sum(fn ($pago) => GestionarComercio::centavos($pago->monto));

        return $venta->estado === 'finalizada' && ! $pagos->contains('tipo', 'reversion')
            && $cobrado > 0 && $cobrado === GestionarComercio::centavos($venta->total);
    }

    private function buscar(Venta $venta, string $tipo): ?MovimientoFidelidad
    {
        return MovimientoFidelidad::withTrashed()->where('venta_id', $venta->id)->where('tipo', $tipo)->lockForUpdate()->first();
    }

    private function revertir(Venta $venta, string $tipo, MovimientoFidelidad $origen): MovimientoFidelidad
    {
        return $this->buscar($venta, $tipo)
            ?? $this->registrar($venta, $tipo, -$origen->puntos, ['movimiento_origen_id' => $origen->id]);
    }

    private function registrar(Venta $venta, string $tipo, int $puntos, array $datos = []): MovimientoFidelidad
    {
        $movimiento = (new MovimientoFidelidad)->forceFill($datos + [
            'cliente_id' => $venta->cliente_id, 'venta_id' => $venta->id, 'tipo' => $tipo,
            'puntos' => $puntos, 'clave_operacion' => 'venta:'.$venta->id.':'.$tipo,
        ]);
        $movimiento->saveOrFail();

        return $movimiento;
    }

    private function conflicto(string $mensaje): never
    {
        throw new ConflictHttpException($mensaje);
    }
}
