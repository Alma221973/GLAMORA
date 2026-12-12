<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Pago extends ModelBase
{
    protected $table = 'pagos';

    public const METODOS = ['efectivo', 'tarjeta', 'transferencia'];

    protected static function booted(): void
    {
        parent::booted();

        $proteger = static fn () => throw new LogicException('Un pago registrado se corrige mediante una reversión.');
        static::updating($proteger);
        static::deleting($proteger);
    }

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'registrado_at' => 'immutable_datetime',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id')->withTrashed();
    }

    public function pagoOrigen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'pago_origen_id')->withTrashed();
    }

    public function reversion(): HasOne
    {
        return $this->hasOne(self::class, 'pago_origen_id')->withTrashed();
    }
}
