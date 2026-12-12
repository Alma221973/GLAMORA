<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Reservacion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Reservacion> */
class ReservacionFactory extends Factory
{
    public function definition(): array
    {
        $inicio = now('UTC')->toImmutable()->addDay()->startOfHour();
        $clave = Str::uuid()->toString();

        return [
            'cliente_id' => Cliente::factory(),
            'inicio_at' => $inicio,
            'fin_at' => $inicio->addMinutes(45),
            'estado' => 'pendiente',
            'origen' => 'presencial',
            'clave_solicitud' => $clave,
            'huella_solicitud' => hash('sha256', $clave),
        ];
    }
}
