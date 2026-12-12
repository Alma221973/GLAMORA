<?php

namespace App\Actions;

use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CotizarServicios
{
    public function calcular(Request $request): array
    {
        $datos = $request->validate([
            'servicios' => ['sometimes', 'array', 'list', 'max:10'],
            'servicios.*' => ['required', 'integer', 'min:1', 'distinct'],
        ], [
            'servicios.array' => 'Selecciona los servicios del catálogo.',
            'servicios.list' => 'La selección debe ser una lista de servicios.',
            'servicios.max' => 'Puedes seleccionar hasta 10 servicios.',
            'servicios.*.distinct' => 'Selecciona cada servicio una sola vez.',
            'servicios.*.integer' => 'La selección contiene un servicio inválido.',
        ]);
        $ids = array_map('intval', $datos['servicios'] ?? []);
        $activos = Servicio::where('estado', 'activo')->whereKey($ids)->get()->keyBy('id');
        if ($activos->count() !== count($ids)) {
            throw ValidationException::withMessages(['servicios' => 'Uno de los servicios ya no está disponible. Actualiza tu selección.']);
        }

        $lineas = collect($ids)->map(fn ($id) => $activos->get($id)->only(['id', 'nombre', 'precio', 'duracion_minutos']));
        $centavos = $lineas->sum(fn ($linea) => GestionarComercio::centavos($linea['precio']));

        return [
            'servicios' => $lineas->all(),
            'total' => GestionarComercio::importe($centavos),
            'duracion_minutos' => (int) $lineas->sum('duracion_minutos'),
        ];
    }
}
