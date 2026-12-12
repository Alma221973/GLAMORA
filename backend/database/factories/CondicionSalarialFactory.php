<?php

namespace Database\Factories;

use App\Models\CondicionSalarial;
use App\Models\Empleado;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CondicionSalarial> */
class CondicionSalarialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'empleado_id' => Empleado::factory(),
            'vigente_desde' => '2030-01-01',
            'salario_por_periodo' => '6000.00',
            'porcentaje_comision' => '10.00',
        ];
    }
}
