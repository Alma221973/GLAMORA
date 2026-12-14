<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends ModelBase
{
    protected $table = 'ventas';

    public const ESTADOS = ['borrador', 'finalizada', 'anulada'];
    public const ETIQUETAS = ['borrador' => 'Pendiente de cobro', 'finalizada' => 'Cobrada', 'anulada' => 'Anulada'];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'vendida_at' => 'immutable_datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id')->withTrashed();
    }

    public function reservacion(): BelongsTo
    {
        return $this->belongsTo(Reservacion::class, 'reservacion_id')->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'venta_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'venta_id');
    }
}
