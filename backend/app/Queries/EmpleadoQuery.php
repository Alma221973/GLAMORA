<?php

namespace App\Queries;

use App\Models\Empleado;
use Illuminate\Pagination\LengthAwarePaginator;

class EmpleadoQuery
{
    public function paginar(array $criterios, bool $administrador, bool $papelera = false): LengthAwarePaginator
    {
        $query = $papelera ? Empleado::onlyTrashed() : Empleado::query();

        if (! $administrador) {
            $query->where('estado', 'activo')->select(['id', 'nombre', 'cargo']);
        } else {
            if ($estado = $criterios['estado'] ?? null) {
                $query->where('estado', $estado);
            }

            if ($fecha = $criterios['fecha'] ?? null) {
                $query->whereDate('fecha_ingreso', $fecha);
            }

            if ($desde = $criterios['fecha_desde'] ?? null) {
                $query->whereDate('fecha_ingreso', '>=', $desde);
            }

            if ($hasta = $criterios['fecha_hasta'] ?? null) {
                $query->whereDate('fecha_ingreso', '<=', $hasta);
            }
        }

        if (($busqueda = $criterios['q'] ?? null) !== null) {
            $patron = '%'.strtr($busqueda, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($coincidencias) => $coincidencias
                ->whereRaw("nombre LIKE ? ESCAPE '!'", [$patron])
                ->when(Empleado::idDeReferencia($busqueda), fn ($q, $id) => $q->orWhere('id', $id))
                ->orWhereRaw("cargo LIKE ? ESCAPE '!'", [$patron]));
        }

        return $query->orderBy('nombre')->orderBy('id')
            ->paginate((int) ($criterios['per_page'] ?? 10))
            ->appends($criterios);
    }
}
