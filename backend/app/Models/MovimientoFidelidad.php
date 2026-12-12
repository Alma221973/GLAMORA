<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;
use LogicException;

class MovimientoFidelidad extends ModelBase
{
    protected $table = 'movimientos_fidelidad';

    public const TIPOS = ['acreditacion', 'canje', 'reversion_acreditacion', 'reversion_canje'];

    protected static function booted(): void
    {
        parent::booted();

        $preservar = static fn () => throw new LogicException('Los movimientos de fidelidad se corrigen con una reversión.');
        static::updating($preservar);
        static::deleting($preservar);

        static::creating(function (self $movimiento): void {
            $positivo = in_array($movimiento->tipo, ['acreditacion', 'reversion_canje'], true);
            if (! in_array($movimiento->tipo, self::TIPOS, true) || ! $movimiento->puntos
                || abs($movimiento->puntos) > 2147483647 || ($movimiento->puntos > 0) !== $positivo) {
                throw ValidationException::withMessages(['puntos' => 'El signo y la cantidad de puntos deben corresponder al tipo de movimiento.']);
            }

            $tipoOrigen = match ($movimiento->tipo) {
                'reversion_acreditacion' => 'acreditacion',
                'reversion_canje' => 'canje',
                default => null,
            };

            if ((string) $movimiento->venta()->lockForUpdate()->value('cliente_id') !== (string) $movimiento->cliente_id) {
                throw ValidationException::withMessages(['venta_id' => 'La venta debe pertenecer al cliente del movimiento.']);
            }

            if ($tipoOrigen === null && $movimiento->movimiento_origen_id === null) {
                return;
            }

            $origen = $movimiento->origen()->lockForUpdate()->first();
            if ($tipoOrigen === null || ! $origen || $origen->tipo !== $tipoOrigen
                || $origen->cliente_id !== $movimiento->cliente_id || $origen->venta_id !== $movimiento->venta_id
                || $movimiento->puntos !== -$origen->puntos) {
                throw ValidationException::withMessages(['movimiento_origen_id' => 'La reversión debe compensar exactamente el movimiento original de la misma venta y cliente.']);
            }
        });
    }

    protected function casts(): array
    {
        return ['cliente_id' => 'integer', 'venta_id' => 'integer', 'puntos' => 'integer'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id')->withTrashed();
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'movimiento_origen_id')->withTrashed();
    }

    public function reversion(): HasOne
    {
        return $this->hasOne(self::class, 'movimiento_origen_id')->withTrashed();
    }
}
