<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class MovimientoInventario extends ModelBase
{
    protected $table = 'movimientos_inventario';

    protected static function booted(): void
    {
        parent::booted();

        $proteger = static fn () => throw new LogicException('El inventario se corrige mediante un movimiento compensatorio.');
        static::updating($proteger);
        static::deleting($proteger);
    }

    protected function casts(): array
    {
        return [
            'delta_existencia' => 'integer',
            'delta_reservadas' => 'integer',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id')->withTrashed();
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id')->withTrashed();
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id')->withTrashed();
    }
}
