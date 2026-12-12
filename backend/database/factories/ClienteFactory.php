<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cliente> */
class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->randomElement(['Ana', 'Sofía', 'Lucía', 'María']).' '.fake()->randomElement(['Flores', 'Peña', 'Núñez', 'Reyes']),
            'telefono' => fake()->numerify('+504 9###-####'),
            'correo_contacto' => fake()->safeEmail(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-65 years', '-18 years')->format('Y-m-d'),
        ];
    }
}
