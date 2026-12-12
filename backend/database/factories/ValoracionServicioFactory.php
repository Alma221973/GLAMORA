<?php

namespace Database\Factories;

use App\Models\ValoracionServicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ValoracionServicio> */
class ValoracionServicioFactory extends Factory
{
    public function definition(): array
    {
        return ['estrellas' => 5, 'comentario' => 'Valoración ficticia de demostración.', 'estado' => 'pendiente'];
    }
}
