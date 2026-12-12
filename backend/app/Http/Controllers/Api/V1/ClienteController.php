<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CambiarBorradoCliente;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarClienteRequest;
use App\Http\Requests\ListarClientesRequest;
use App\Http\Resources\Api\V1\ClienteResource;
use App\Models\Cliente;
use App\Queries\ClienteQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ClienteController extends Controller
{
    public function index(ListarClientesRequest $request, ClienteQuery $query): AnonymousResourceCollection
    {
        return ClienteResource::collection($query->paginar($request->criterios()));
    }

    public function papelera(ListarClientesRequest $request, ClienteQuery $query): AnonymousResourceCollection
    {
        return ClienteResource::collection($query->paginar($request->criterios(), papelera: true));
    }

    public function store(GuardarClienteRequest $request): JsonResponse
    {
        $cliente = Cliente::create($request->validated());

        return (new ClienteResource($cliente))->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.clientes.show', $cliente));
    }

    public function show(Cliente $cliente): ClienteResource
    {
        Gate::authorize('view', $cliente);

        return new ClienteResource($cliente);
    }

    public function update(GuardarClienteRequest $request, Cliente $cliente): ClienteResource
    {
        $cliente->update($request->validated());

        return new ClienteResource($cliente);
    }

    public function destroy(Cliente $cliente, CambiarBorradoCliente $accion): Response
    {
        Gate::authorize('delete', $cliente);
        $accion->eliminar($cliente);

        return response()->noContent();
    }

    public function restaurar(int $cliente, CambiarBorradoCliente $accion): ClienteResource
    {
        Gate::authorize('restore', Cliente::class);

        return new ClienteResource($accion->restaurar($cliente));
    }
}
