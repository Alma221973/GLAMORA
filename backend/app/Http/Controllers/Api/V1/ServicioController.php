<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\GestionarServicio;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarServicioRequest;
use App\Http\Requests\ListarServiciosRequest;
use App\Http\Resources\Api\V1\ServicioResource;
use App\Models\Servicio;
use App\Queries\ServicioQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ServicioController extends Controller
{
    public function index(ListarServiciosRequest $request, ServicioQuery $query): AnonymousResourceCollection
    {
        return ServicioResource::collection($query->paginar($request->criterios(), Gate::denies('manage', Servicio::class)));
    }

    public function papelera(ListarServiciosRequest $request, ServicioQuery $query): AnonymousResourceCollection
    {
        return ServicioResource::collection($query->paginar($request->criterios(), soloActivos: false, papelera: true));
    }

    public function store(GuardarServicioRequest $request, GestionarServicio $accion): JsonResponse
    {
        $servicio = $accion->guardar(new Servicio, $request->validated());

        return (new ServicioResource($servicio))->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.servicios.show', $servicio));
    }

    public function show(Servicio $servicio): ServicioResource
    {
        Gate::authorize('view', $servicio);

        return new ServicioResource($servicio);
    }

    public function update(GuardarServicioRequest $request, Servicio $servicio, GestionarServicio $accion): ServicioResource
    {
        return new ServicioResource($accion->guardar($servicio, $request->validated()));
    }

    public function destroy(Servicio $servicio, GestionarServicio $accion): Response
    {
        Gate::authorize('manage', Servicio::class);
        $accion->eliminar($servicio);

        return response()->noContent();
    }

    public function restaurar(int $servicio, GestionarServicio $accion): ServicioResource
    {
        Gate::authorize('manage', Servicio::class);

        return new ServicioResource($accion->restaurar($servicio));
    }
}
