<?php

namespace App\Models;

use Database\Factories\CondicionSalarialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class CondicionSalarial extends ModelBase
{
    /** @use HasFactory<CondicionSalarialFactory> */
    use HasFactory;

    protected $table = 'condiciones_salariales';

    protected $attributes = ['porcentaje_comision' => '0.00'];

    protected $hidden = ['salario_por_periodo', 'porcentaje_comision'];

    protected static function booted(): void
    {
        parent::booted();

        static::updating(function (self $condicion): void {
            $restaura = $condicion->getRawOriginal('deleted_at') !== null && $condicion->deleted_at === null;
            $campos = $restaura
                ? ['deleted_at', 'deleted_by']
                : ['salario_por_periodo', 'porcentaje_comision'];
            if (! $condicion->esFutura()
                || array_diff(array_keys($condicion->getDirty()), [...$campos, 'updated_at', 'updated_by'])
                || $condicion->nominas()->withTrashed()->lockForUpdate()->first()) {
                throw new LogicException('Registra una nueva vigencia para cambiar las condiciones salariales.');
            }
        });

        static::deleting(function (self $condicion): void {
            if ($condicion->vigente_desde->toDateString() <= today('America/Tegucigalpa')->toDateString()
                || $condicion->nominas()->withTrashed()->lockForUpdate()->first()) {
                throw new LogicException('Solo se archivan vigencias futuras que nunca se han utilizado.');
            }
        });
    }

    public function esFutura(): bool
    {
        return $this->vigente_desde->toDateString() > today('America/Tegucigalpa')->toDateString();
    }

    protected function casts(): array
    {
        return [
            'vigente_desde' => 'immutable_date',
            'salario_por_periodo' => 'decimal:2',
            'porcentaje_comision' => 'decimal:2',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    public function nominas(): HasMany
    {
        return $this->hasMany(Nomina::class, 'condicion_salarial_id');
    }
}
