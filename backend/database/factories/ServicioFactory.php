<?php

namespace Database\Factories;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Servicio> */
class ServicioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => 'Cuidado de salón '.Str::random(12),
            'categoria' => 'Belleza',
            'descripcion' => 'Atención personalizada con acabado de salón.',
            'precio' => '350.00',
            'duracion_minutos' => 45,
            'estado' => 'activo',
        ];
    }
}
