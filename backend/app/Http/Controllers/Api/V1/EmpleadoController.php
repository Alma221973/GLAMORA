<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\GestionarEmpleado;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarEmpleadoRequest;
use App\Http\Requests\ListarEmpleadosRequest;
use App\Http\Resources\Api\V1\EmpleadoResource;
use App\Models\Empleado;
use App\Queries\EmpleadoQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class EmpleadoController extends Controller
{
    public function index(ListarEmpleadosRequest $request, EmpleadoQuery $query): AnonymousResourceCollection
    {
        return EmpleadoResource::collection($query->paginar($request->criterios(), Gate::allows('manage', Empleado::class)));
    }

    public function papelera(ListarEmpleadosRequest $request, EmpleadoQuery $query): AnonymousResourceCollection
    {
        return EmpleadoResource::collection($query->paginar($request->criterios(), administrador: true, papelera: true));
    }

    public function store(GuardarEmpleadoRequest $request, GestionarEmpleado $accion): JsonResponse
    {
        $empleado = $accion->guardar(new Empleado, $request->validated());

        return (new EmpleadoResource($empleado))->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.empleados.show', $empleado));
    }

    public function show(Empleado $empleado): EmpleadoResource
    {
        Gate::authorize('view', $empleado);

        return new EmpleadoResource($empleado);
    }

    public function update(GuardarEmpleadoRequest $request, Empleado $empleado, GestionarEmpleado $accion): EmpleadoResource
    {
        return new EmpleadoResource($accion->guardar($empleado, $request->validated()));
    }

    public function destroy(Empleado $empleado, GestionarEmpleado $accion): Response
    {
        Gate::authorize('manage', Empleado::class);
        $accion->eliminar($empleado);

        return response()->noContent();
    }

    public function restaurar(int $empleado, GestionarEmpleado $accion): EmpleadoResource
    {
        Gate::authorize('manage', Empleado::class);

        return new EmpleadoResource($accion->restaurar($empleado));
    }
}
