<?php

namespace App\Queries;

use App\Models\Cliente;
use Illuminate\Pagination\LengthAwarePaginator;

class ClienteQuery
{
    public function paginar(array $criterios, bool $papelera = false): LengthAwarePaginator
    {
        $query = $papelera ? Cliente::onlyTrashed() : Cliente::query();

        if (($busqueda = $criterios['q'] ?? null) !== null) {
            $patron = '%'.strtr($busqueda, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($coincidencias) => $coincidencias
                ->whereRaw("nombre LIKE ? ESCAPE '!'", [$patron])
                ->when(Cliente::idDeReferencia($busqueda), fn ($q, $id) => $q->orWhere('id', $id))
                ->orWhereRaw("telefono LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("correo_contacto LIKE ? ESCAPE '!'", [$patron]));
        }

        if ($fecha = $criterios['fecha'] ?? null) {
            $inicio = \Carbon\CarbonImmutable::parse($fecha, 'America/Tegucigalpa');
            $query->where('created_at', '>=', $inicio->utc())
                ->where('created_at', '<', $inicio->addDay()->utc());
        }

        if ($desde = $criterios['fecha_desde'] ?? null) {
            $query->where('created_at', '>=', $desde.' 00:00:00');
        }

        if ($hasta = $criterios['fecha_hasta'] ?? null) {
            $query->where('created_at', '<=', $hasta.' 23:59:59');
        }

        return $query->orderBy('nombre')->orderBy('id')
            ->paginate((int) ($criterios['per_page'] ?? 10))
            ->appends($criterios);
    }
}
