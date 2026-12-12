<?php

namespace Database\Factories;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Producto> */
class ProductoFactory extends Factory
{
    public function definition(): array
    {
        return ['sku' => 'GL-'.Str::upper(Str::random(10)), 'nombre' => 'Cuidado de belleza', 'categoria' => 'Cuidado',
            'descripcion' => 'Producto ficticio para demostración.', 'precio' => '180.00', 'estado' => 'activo'];
    }
}
