<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServicioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'categoria' => $this->categoria,
            'precio' => $this->precio,
            'duracion_minutos' => $this->duracion_minutos,
            $this->mergeWhen($request->user()->can('manage', Servicio::class), fn () => [
                'descripcion' => $this->descripcion,
                'estado' => $this->estado,
                'imagen_url' => $this->imagen_ruta ? route('servicios.imagen', $this->resource) : null,
                'deleted_at' => $this->deleted_at?->toISOString(),
            ]),
        ];
    }
}
