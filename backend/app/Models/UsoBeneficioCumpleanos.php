<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use LogicException;

class UsoBeneficioCumpleanos extends ModelBase
{
    protected $table = 'usos_beneficio_cumpleanos';

    protected $attributes = ['estado' => 'usado'];

    public const ESTADOS = ['usado', 'anulado'];

    protected static function booted(): void
    {
        parent::booted();

        static::creating(function (self $uso): void {
            if ($uso->estado !== 'usado' || (string) $uso->venta()->lockForUpdate()->value('cliente_id') !== (string) $uso->cliente_id) {
                throw ValidationException::withMessages(['venta_id' => 'El uso debe registrarse para una venta del cliente.']);
            }
        });

        static::updating(function (self $uso): void {
            if ($uso->getRawOriginal('estado') !== 'usado' || $uso->estado !== 'anulado'
                || array_diff(array_keys($uso->getDirty()), ['estado', 'updated_by', 'updated_at'])) {
                throw new LogicException('Un beneficio registrado solo admite la transición a anulado.');
            }
        });

        static::deleting(static fn () => throw new LogicException('El uso del beneficio se conserva como historial.'));
    }

    protected function casts(): array
    {
        return ['anio' => 'integer', 'usado_at' => 'immutable_datetime'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id')->withTrashed();
    }
}
