<?php

namespace Database\Factories;

use App\Models\PeriodoNomina;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PeriodoNomina> */
class PeriodoNominaFactory extends Factory
{
    public function definition(): array
    {
        return ['fecha_inicio' => '2030-01-01', 'fecha_fin' => '2030-01-31'];
    }
}
