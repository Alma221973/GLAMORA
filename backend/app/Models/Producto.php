<?php

namespace App\Models;

use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends ModelBase
{
    /** @use HasFactory<ProductoFactory> */
    use HasFactory;

    protected $table = 'productos';

    public const ESTADOS = ['activo', 'inactivo'];

    protected $fillable = [
        'sku',
        'nombre',
        'categoria',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'existencia' => 'integer',
            'reservadas' => 'integer',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'producto_id');
    }

    public function fotoDemostracion(): ?string
    {
        if ($this->imagen_ruta || ! preg_match('/\AGL-DEMO-(0[1-9]|1[0-9]|20)\z/', (string) $this->sku)) {
            return null;
        }

        $ruta = database_path('seeders/assets/productos/'.$this->sku.'.jpg');

        return is_file($ruta) ? $ruta : null;
    }
}
