<?php

namespace App\Actions;

use App\Models\CondicionSalarial;
use App\Models\Empleado;
use App\Models\Nomina;
use App\Models\PeriodoNomina;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarNomina
{
    public function condicion(array $datos): CondicionSalarial
    {
        return DB::transaction(function () use ($datos): CondicionSalarial {
            Empleado::lockForUpdate()->findOrFail($datos['empleado_id']);
            if (CondicionSalarial::withTrashed()->where('empleado_id', $datos['empleado_id'])
                ->whereDate('vigente_desde', $datos['vigente_desde'])->lockForUpdate()->first()) {
                $this->conflicto('Ya existe una condición para ese empleado y fecha.');
            }

            $condicion = new CondicionSalarial;
            $this->guardar($condicion, $datos);

            return $condicion;
        }, 3);
    }

    public function periodo(array $datos): PeriodoNomina
    {
        $periodo = new PeriodoNomina;
        $this->guardar($periodo, $datos);

        return $periodo;
    }

    public function corregirCondicion(CondicionSalarial $condicion, array $datos): void
    {
        DB::transaction(function () use ($condicion, $datos) {
            Empleado::lockForUpdate()->findOrFail($condicion->empleado_id);
            $actual = CondicionSalarial::lockForUpdate()->findOrFail($condicion->id);
            if (! $actual->esFutura() || $actual->nominas()->withTrashed()->lockForUpdate()->first()) {
                $this->conflicto('Solo se pueden corregir condiciones futuras que nunca se han utilizado.');
            }

            $this->guardar($actual, $datos);
        }, 3);
    }

    public function archivarCondicion(CondicionSalarial $condicion, bool $restaurar): void
    {
        DB::transaction(function () use ($condicion, $restaurar) {
            Empleado::withTrashed()->lockForUpdate()->findOrFail($condicion->empleado_id);
            $actual = ($restaurar ? CondicionSalarial::onlyTrashed() : CondicionSalarial::query())
                ->lockForUpdate()->findOrFail($condicion->id);
            if ($actual->vigente_desde->toDateString() <= today('America/Tegucigalpa')->toDateString()
                || $actual->nominas()->withTrashed()->lockForUpdate()->first()) {
                $this->conflicto('Solo se archivan o restauran vigencias futuras que nunca se han utilizado.');
            }
            if (! ($restaurar ? $actual->restore() : $actual->delete())) {
                $this->conflicto('No se pudo actualizar la condición salarial.');
            }
        }, 3);
    }

    public function archivarPeriodo(PeriodoNomina $periodo, bool $restaurar): void
    {
        DB::transaction(function () use ($periodo, $restaurar) {
            $actual = ($restaurar ? PeriodoNomina::onlyTrashed() : PeriodoNomina::query())
                ->lockForUpdate()->findOrFail($periodo->id);
            if ($actual->estado !== 'abierto' || $actual->nominas()->withTrashed()->lockForUpdate()->first()
                || ! ($restaurar ? $actual->restore() : $actual->delete())) {
                $this->conflicto('Solo se archivan o restauran períodos abiertos sin nóminas.');
            }
        }, 3);
    }

    public function cerrar(PeriodoNomina $periodo): PeriodoNomina
    {
        return DB::transaction(function () use ($periodo) {
            $periodo = PeriodoNomina::lockForUpdate()->findOrFail($periodo->id);
            if ($periodo->estado === 'cerrado') {
                return $periodo;
            }

            $nominas = $periodo->nominas()->lockForUpdate()->get(['id', 'estado']);
            if ($nominas->isEmpty() || $nominas->contains(fn (Nomina $nomina) => in_array($nomina->estado, ['borrador', 'aprobada'], true))) {
                $this->conflicto('El período necesita nóminas y todas deben estar resueltas antes de cerrarlo.');
            }

            $this->guardar($periodo, ['estado' => 'cerrado', 'cerrado_at' => now()]);

            return $periodo;
        }, 3);
    }

    public function generar(array $datos): Nomina
    {
        return DB::transaction(function () use ($datos): Nomina {
            $empleado = Empleado::lockForUpdate()->findOrFail($datos['empleado_id']);
            $periodo = PeriodoNomina::lockForUpdate()->findOrFail($datos['periodo_nomina_id']);
            $this->abierto($periodo);
            if ($periodo->fecha_fin->lt($empleado->fecha_ingreso)) {
                throw ValidationException::withMessages(['empleado_id' => 'El período termina antes de la fecha de ingreso del empleado.']);
            }
            if ($periodo->nominas()->withTrashed()->where('empleado_id', $empleado->id)->lockForUpdate()->first()) {
                $this->conflicto('Ya existe una nómina para el empleado y el período, incluso en papelera.');
            }

            $condicion = CondicionSalarial::where('empleado_id', $empleado->id)
                ->whereDate('vigente_desde', '<=', $periodo->fecha_inicio->toDateString())
                ->latest('vigente_desde')->lockForUpdate()->first();
            if (! $condicion) {
                throw ValidationException::withMessages(['empleado_id' => 'Registra una condición salarial vigente al inicio del período.']);
            }

            $nomina = new Nomina;
            $this->guardar($nomina, [
                'empleado_id' => $empleado->id,
                'periodo_nomina_id' => $periodo->id,
                'condicion_salarial_id' => $condicion->id,
            ] + $this->calcular($condicion->salario_por_periodo, $condicion->porcentaje_comision, $datos));

            return $nomina;
        }, 3);
    }

    public function editar(Nomina $nomina, array $datos): Nomina
    {
        return $this->sobreNomina($nomina, function (Nomina $actual, PeriodoNomina $periodo) use ($datos): Nomina {
            $this->abierto($periodo);
            if ($actual->estado !== 'borrador') {
                $this->conflicto('Solo pueden editarse nóminas en borrador.');
            }
            $this->guardar($actual, $this->calcular($actual->salario_base, $actual->porcentaje_comision, $datos));

            return $actual;
        });
    }

    public function cambiar(Nomina $nomina, string $accion, ?string $clave = null): Nomina
    {
        return $this->sobreNomina($nomina, function (Nomina $actual, PeriodoNomina $periodo) use ($accion, $clave): Nomina {
            if ($accion === 'pagar' && $actual->estado === 'pagada' && $actual->clave_pago === $clave) {
                return $actual;
            }

            $this->abierto($periodo);
            $estado = match ($accion) {
                'aprobar' => $actual->estado === 'borrador' ? 'aprobada' : null,
                'pagar' => $actual->estado === 'aprobada' && $actual->total_neto !== '0.00' ? 'pagada' : null,
                'sin-saldo' => $actual->estado === 'aprobada' && $actual->total_neto === '0.00' ? 'sin_saldo' : null,
                'anular' => in_array($actual->estado, ['borrador', 'aprobada'], true) ? 'anulada' : null,
                default => null,
            };
            if (! $estado) {
                $this->conflicto('La acción solicitada no está permitida en el estado actual.');
            }

            $datos = ['estado' => $estado];
            if ($estado === 'pagada') {
                if (Nomina::withTrashed()->where('clave_pago', $clave)->lockForUpdate()->first()) {
                    $this->conflicto('La clave de pago ya fue usada.');
                }
                $datos += ['clave_pago' => $clave, 'pagado_at' => now(), 'pagado_por' => Auth::id()];
            }
            $this->guardar($actual, $datos);

            return $actual;
        });
    }

    public function papelera(Nomina $nomina, bool $restaurar): void
    {
        $this->sobreNomina($nomina, function (Nomina $actual, PeriodoNomina $periodo) use ($restaurar): void {
            $this->abierto($periodo);
            if ($actual->estado !== 'borrador' || ! ($restaurar ? $actual->restore() : $actual->delete())) {
                $this->conflicto('Solo se archivan o restauran borradores.');
            }
        }, $restaurar);
    }

    private function sobreNomina(Nomina $nomina, callable $operacion, bool $papelera = false): mixed
    {
        return DB::transaction(function () use ($nomina, $operacion, $papelera) {
            Empleado::withTrashed()->lockForUpdate()->findOrFail($nomina->empleado_id);
            $periodo = PeriodoNomina::lockForUpdate()->findOrFail($nomina->periodo_nomina_id);
            $actual = ($papelera ? Nomina::onlyTrashed() : Nomina::query())->lockForUpdate()->findOrFail($nomina->id);

            return $operacion($actual, $periodo);
        }, 3);
    }

    private function calcular(string $salario, string $porcentaje, array $datos): array
    {
        $base = $this->centavos((string) $datos['base_comisionable']);
        $deducciones = $this->centavos((string) $datos['deducciones']);
        $comision = intdiv($base * $this->centavos($porcentaje) + 5000, 10000);
        $neto = $this->centavos($salario) + $comision - $deducciones;
        if ($neto < 0 || $neto > 999999999999) {
            throw ValidationException::withMessages(['deducciones' => 'El total neto debe quedar entre L 0.00 y L 9,999,999,999.99.']);
        }

        return [
            'salario_base' => $salario, 'porcentaje_comision' => $porcentaje,
            'base_comisionable' => $this->importe($base), 'comision' => $this->importe($comision),
            'deducciones' => $this->importe($deducciones), 'motivo_deduccion' => $datos['motivo_deduccion'] ?? null,
            'total_neto' => $this->importe($neto),
        ];
    }

    private function centavos(string $valor): int
    {
        [$entero, $decimal] = array_pad(explode('.', $valor, 2), 2, '');

        return (int) $entero * 100 + (int) str_pad($decimal, 2, '0');
    }

    private function importe(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function abierto(PeriodoNomina $periodo): void
    {
        if ($periodo->estado !== 'abierto') {
            $this->conflicto('El período de nómina está cerrado.');
        }
    }

    private function guardar($modelo, array $datos): void
    {
        if (! $modelo->forceFill($datos)->save()) {
            $this->conflicto('La operación no pudo guardarse.');
        }
    }

    private function conflicto(string $mensaje): never
    {
        throw new ConflictHttpException($mensaje);
    }
}
