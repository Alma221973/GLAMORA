<?php

namespace Database\Factories;

use App\Models\MovimientoFidelidad;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<MovimientoFidelidad> */
class MovimientoFidelidadFactory extends Factory
{
    public function definition(): array
    {
        return ['tipo' => 'acreditacion', 'puntos' => 1, 'clave_operacion' => 'prueba:'.Str::uuid()];
    }
}
