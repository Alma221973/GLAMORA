<?php

namespace App\Models;

use Database\Factories\PeriodoNominaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PeriodoNomina extends ModelBase
{
    /** @use HasFactory<PeriodoNominaFactory> */
    use HasFactory;

    protected $table = 'periodos_nomina';

    protected $attributes = ['estado' => 'abierto'];

    public const ESTADOS = ['abierto', 'cerrado'];

    protected static function booted(): void
    {
        parent::booted();

        static::updating(function (self $periodo): void {
            if ($periodo->getRawOriginal('estado') === 'cerrado' || $periodo->isDirty(['fecha_inicio', 'fecha_fin'])) {
                throw new LogicException('Las fechas del período son fijas y un período cerrado se conserva sin cambios.');
            }
        });
    }

    public function delete()
    {
        return $this->getConnection()->transaction(function () {
            $actual = self::withTrashed()->lockForUpdate()->findOrFail($this->getKey());
            if ($actual->estado !== 'abierto' || $actual->nominas()->withTrashed()->lockForUpdate()->first()) {
                throw new LogicException('Solo se puede archivar un período abierto sin nóminas.');
            }

            return $actual->trashed() ? false : parent::delete();
        }, 3);
    }

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'immutable_date',
            'fecha_fin' => 'immutable_date',
            'cerrado_at' => 'immutable_datetime',
        ];
    }

    public function nominas(): HasMany
    {
        return $this->hasMany(Nomina::class, 'periodo_nomina_id');
    }
}
