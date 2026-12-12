<?php

namespace Database\Factories;

use App\Models\Empleado;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Empleado> */
class EmpleadoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->randomElement(['Ana', 'Sofía', 'Lucía', 'María']).' '.fake()->randomElement(['Flores', 'Peña', 'Núñez', 'Reyes']),
            'telefono' => fake()->numerify('+504 9###-####'),
            'correo_contacto' => fake()->safeEmail(),
            'cargo' => fake()->randomElement(['Estilista', 'Manicurista', 'Maquillista', 'Especialista facial']),
            'fecha_ingreso' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'estado' => 'activo',
        ];
    }
}
