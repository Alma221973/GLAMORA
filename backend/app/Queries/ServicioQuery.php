<?php

namespace App\Queries;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ServicioQuery
{
    public function paginar(array $criterios, bool $soloActivos, bool $papelera = false, bool $conValoraciones = false): LengthAwarePaginator
    {
        $query = $this->base($soloActivos, $papelera);
        if ($conValoraciones) {
            $query->withCount('valoracionesPublicadas')->withAvg('valoracionesPublicadas', 'estrellas');
        }

        if (($busqueda = $criterios['q'] ?? null) !== null) {
            $patron = '%'.strtr($busqueda, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $filtro) => $filtro
                ->whereRaw("nombre LIKE ? ESCAPE '!'", [$patron])
                ->when(Servicio::idDeReferencia($busqueda), fn ($q, $id) => $q->orWhere('id', $id))
                ->orWhereRaw("categoria LIKE ? ESCAPE '!'", [$patron]));
        }

        foreach (['categoria' => ['categoria', '='], 'estado' => ['estado', '='],
            'precio_desde' => ['precio', '>='], 'precio_hasta' => ['precio', '<=']] as $clave => [$columna, $operador]) {
            if (isset($criterios[$clave])) {
                $query->where($columna, $operador, $criterios[$clave]);
            }
        }

        return $query->orderBy('nombre')->orderBy('id')
            ->paginate((int) ($criterios['per_page'] ?? 10))->appends($criterios);
    }

    public function categorias(bool $soloActivos, bool $papelera): Collection
    {
        return $this->base($soloActivos, $papelera)->distinct()->orderBy('categoria')->pluck('categoria');
    }

    private function base(bool $soloActivos, bool $papelera): Builder
    {
        $query = $papelera ? Servicio::onlyTrashed() : Servicio::query();

        return $soloActivos ? $query->where('estado', 'activo') : $query;
    }
}
