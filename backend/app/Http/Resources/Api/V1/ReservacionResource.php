<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\UserRole;
use App\Models\Reservacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $empleado = $request->user()->role === UserRole::Empleado;
        return [
            'id' => $this->id,
            'estado' => $this->estado,
            'origen' => $this->when(! $empleado, $this->origen),
            'inicio' => $this->when(! $empleado, $this->inicio_at->setTimezone(Reservacion::ZONA_HORARIA)->toIso8601String()),
            'fin' => $this->when(! $empleado, $this->fin_at->setTimezone(Reservacion::ZONA_HORARIA)->toIso8601String()),
            'cliente' => $this->when(! $empleado, fn () => ['id' => $this->cliente_id, 'nombre' => $this->cliente?->nombre]),
            'detalles' => $this->detalles->map(fn ($detalle) => [
                'orden' => $detalle->orden,
                'servicio_id' => $detalle->servicio_id,
                'servicio' => $detalle->servicio?->nombre,
                'empleado_id' => $detalle->empleado_id,
                'empleado' => $detalle->empleado?->nombre,
                'inicio' => $detalle->inicio_at->setTimezone(Reservacion::ZONA_HORARIA)->toIso8601String(),
                'fin' => $detalle->fin_at->setTimezone(Reservacion::ZONA_HORARIA)->toIso8601String(),
                'duracion_minutos' => $detalle->duracion_minutos,
            ] + ($empleado ? [] : ['precio' => $detalle->precio_acordado])),
        ];
    }
}
