<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmpleadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'cargo' => $this->cargo,
            $this->mergeWhen($request->user()->can('manage', Empleado::class), fn () => [
                'telefono' => $this->telefono,
                'correo_contacto' => $this->correo_contacto,
                'fecha_ingreso' => $this->fecha_ingreso?->toDateString(),
                'estado' => $this->estado,
                'user_id' => $this->user_id,
                'deleted_at' => $this->deleted_at?->toISOString(),
            ]),
        ];
    }
}
