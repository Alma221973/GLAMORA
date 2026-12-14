<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pedido extends ModelBase
{
    protected $table = 'pedidos';

    public const ESTADOS = ['pendiente_retiro', 'listo_retiro', 'recogido', 'cancelado'];

    public const ETIQUETAS = [
        'pendiente_retiro' => 'En preparación',
        'listo_retiro' => 'Listo para recoger',
        'recogido' => 'Entregado',
        'cancelado' => 'Cancelado',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
        ];
    }

    public function estadoEntrega(): string
    {
        if ($this->estado === 'recogido') {
            return match ($this->venta?->estado) {
                'finalizada' => 'Entregado y pagado',
                'anulada' => 'Entregado · Venta anulada',
                default => 'Entregado',
            };
        }

        return self::ETIQUETAS[$this->estado];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }

    public function venta(): HasOne
    {
        return $this->hasOne(Venta::class, 'pedido_id')->withTrashed();
    }
}
