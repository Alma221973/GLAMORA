<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

class Nomina extends ModelBase
{
    protected $table = 'nominas';

    protected $attributes = ['estado' => 'borrador'];

    protected $hidden = [
        'salario_base', 'base_comisionable', 'porcentaje_comision', 'comision', 'deducciones',
        'motivo_deduccion', 'total_neto', 'pagado_por', 'clave_pago',
    ];

    public const ESTADOS = ['borrador', 'aprobada', 'pagada', 'anulada', 'sin_saldo'];

    public function explicacionSinSaldo(): string
    {
        if ($this->deducciones === '0.00') {
            return 'El salario base y la comisión de este período suman L 0.00. No quedó un pago pendiente.';
        }

        return 'Las deducciones de L '.$this->deducciones.' cubrieron todo el importe de la liquidación.'
            .($this->motivo_deduccion ? ' Motivo registrado: '.$this->motivo_deduccion.'.' : '')
            .' No quedó un pago pendiente.';
    }

    public const ETIQUETAS = [
        'borrador' => 'En revisión',
        'aprobada' => 'Por pagar',
        'pagada' => 'Pagada',
        'anulada' => 'Anulada',
        'sin_saldo' => 'Sin saldo',
    ];

    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(function () use ($options) {
            if ($this->exists && $this->isDirty(['empleado_id', 'periodo_nomina_id'])) {
                throw new LogicException('El empleado y el período de una nómina son fijos.');
            }

            Empleado::withTrashed()->lockForUpdate()->findOrFail($this->empleado_id);
            $periodo = PeriodoNomina::lockForUpdate()->findOrFail($this->periodo_nomina_id);
            if ($periodo->estado !== 'abierto') {
                throw new LogicException('El período de nómina está cerrado.');
            }

            $actual = $this->exists ? self::withTrashed()->lockForUpdate()->findOrFail($this->getKey()) : null;
            $restaura = $actual?->trashed() && $this->isDirty('deleted_at') && $this->deleted_at === null;
            if ($actual?->trashed() && ! $restaura) {
                throw new LogicException('Restaura la nómina antes de editarla.');
            }
            $this->comprobarEstado($actual);
            $this->comprobarImportes();

            if (! $actual || $restaura) {
                $solapada = self::query()->join('periodos_nomina', 'periodos_nomina.id', '=', 'nominas.periodo_nomina_id')
                    ->where('nominas.empleado_id', $this->empleado_id)
                    ->where('nominas.estado', '<>', 'anulada')
                    ->whereDate('periodos_nomina.fecha_inicio', '<=', $periodo->fecha_fin->toDateString())
                    ->whereDate('periodos_nomina.fecha_fin', '>=', $periodo->fecha_inicio->toDateString())
                    ->lockForUpdate()->first(['nominas.id']);
                if ($solapada) {
                    throw ValidationException::withMessages(['periodo_nomina_id' => 'El empleado ya tiene una nómina en un período superpuesto.']);
                }
            }

            return parent::save($options);
        }, 3);
    }

    public function delete()
    {
        return $this->getConnection()->transaction(function () {
            Empleado::withTrashed()->lockForUpdate()->findOrFail($this->empleado_id);
            $periodo = PeriodoNomina::lockForUpdate()->findOrFail($this->periodo_nomina_id);
            $actual = self::withTrashed()->lockForUpdate()->findOrFail($this->getKey());
            if ($actual->estado !== 'borrador' || $periodo->estado !== 'abierto') {
                throw new LogicException('Solo se archivan borradores de un período abierto.');
            }

            return $actual->trashed() ? false : parent::delete();
        }, 3);
    }

    private function comprobarEstado(?self $actual): void
    {
        $anterior = $actual?->estado;
        $permitidos = match ($anterior) {
            null => ['borrador'],
            'borrador' => ['borrador', 'aprobada', 'anulada'],
            'aprobada' => ['pagada', 'sin_saldo', 'anulada'],
            default => [],
        };
        if (! in_array($this->estado, $permitidos, true) ||
            ($anterior === 'aprobada' && array_diff(array_keys($this->getDirty()), ['estado', 'pagado_at', 'pagado_por', 'clave_pago']))) {
            throw new LogicException('La transición no está permitida o intenta modificar una nómina aprobada.');
        }

        if ($this->estado === 'pagada') {
            if (! $this->pagado_at || ! $this->pagado_por || (string) $this->pagado_por !== (string) Auth::id()
                || ! Str::isUuid((string) $this->clave_pago)) {
                throw ValidationException::withMessages(['clave_pago' => 'El pago requiere fecha, usuario autenticado como responsable y una clave válida.']);
            }
        } elseif ($this->pagado_at !== null || $this->pagado_por !== null || $this->clave_pago !== null) {
            throw ValidationException::withMessages(['clave_pago' => 'Solo una nómina pagada tiene datos de pago.']);
        }
    }

    private function comprobarImportes(): void
    {
        $convertir = function (string $campo): int {
            $valor = (string) ($this->getAttributes()[$campo] ?? '');
            if (! preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $valor)) {
                throw ValidationException::withMessages([$campo => 'Indica un importe no negativo con hasta dos decimales.']);
            }

            [$entero, $fraccion] = array_pad(explode('.', $valor, 2), 2, '');

            return (int) $entero * 100 + (int) str_pad($fraccion, 2, '0');
        };

        $porcentaje = $convertir('porcentaje_comision');
        $base = $convertir('base_comisionable');
        $comision = $convertir('comision');
        $deducciones = $convertir('deducciones');
        $neto = $convertir('total_neto');

        if ($porcentaje > 10000 || $comision !== intdiv($base * $porcentaje + 5000, 10000)) {
            throw ValidationException::withMessages(['comision' => 'La comisión no coincide con la base y el porcentaje.']);
        }
        if ($deducciones > 0 && trim((string) $this->motivo_deduccion) === '') {
            throw ValidationException::withMessages(['motivo_deduccion' => 'Indica el motivo de la deducción.']);
        }
        if ($neto !== $convertir('salario_base') + $comision - $deducciones
            || ($this->estado === 'pagada' && $neto === 0) || ($this->estado === 'sin_saldo' && $neto !== 0)) {
            throw ValidationException::withMessages(['total_neto' => 'El neto debe coincidir con el cálculo y con el estado de la nómina.']);
        }
    }

    protected function casts(): array
    {
        return [
            'salario_base' => 'decimal:2',
            'base_comisionable' => 'decimal:2',
            'porcentaje_comision' => 'decimal:2',
            'comision' => 'decimal:2',
            'deducciones' => 'decimal:2',
            'total_neto' => 'decimal:2',
            'pagado_at' => 'immutable_datetime',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoNomina::class, 'periodo_nomina_id')->withTrashed();
    }

    public function condicionSalarial(): BelongsTo
    {
        return $this->belongsTo(CondicionSalarial::class, 'condicion_salarial_id')->withTrashed();
    }

    public function pagador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pagado_por');
    }
}
