<?php

namespace App\Http\Controllers\Web;

use App\Actions\CambiarBorradoCliente;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarClienteRequest;
use App\Http\Requests\ListarClientesRequest;
use App\Models\Cliente;
use App\Queries\ClienteQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ClienteController extends Controller
{
    public function index(ListarClientesRequest $request, ClienteQuery $query): View
    {
        return $this->listado($request, $query, papelera: false);
    }

    public function papelera(ListarClientesRequest $request, ClienteQuery $query): View
    {
        return $this->listado($request, $query, papelera: true);
    }

    private function listado(ListarClientesRequest $request, ClienteQuery $query, bool $papelera): View
    {
        $criterios = $request->criterios();

        $clientes = $query->paginar($criterios, $papelera);
        if (! $papelera) {
            $clientes->getCollection()->load('usuario:id,created_at');
        }

        return view('clientes.index', [
            'clientes' => $clientes,
            'criterios' => $criterios,
            'cantidades' => ListarClientesRequest::CANTIDADES,
            'papelera' => $papelera,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Cliente::class);

        return view('clientes.formulario', ['cliente' => new Cliente]);
    }

    public function store(GuardarClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::create($request->validated());

        return to_route('clientes.show', $cliente)->with('exito', 'Cliente registrado.');
    }

    public function show(Cliente $cliente): View
    {
        Gate::authorize('view', $cliente);

        return view('clientes.show', compact('cliente'));
    }

    public function foto(Cliente $cliente)
    {
        Gate::authorize('view', $cliente);
        $ruta = $cliente->usuario?->rutaFoto();
        $disco = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($ruta && $disco->exists($ruta), 404);

        return $disco->response($ruta, 'perfil', [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function edit(Cliente $cliente): View
    {
        Gate::authorize('update', $cliente);

        return view('clientes.formulario', compact('cliente'));
    }

    public function update(GuardarClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return to_route('clientes.show', $cliente)->with('exito', 'Cliente actualizado.');
    }

    public function destroy(Cliente $cliente, CambiarBorradoCliente $accion): RedirectResponse
    {
        Gate::authorize('delete', $cliente);

        try {
            $accion->eliminar($cliente);
        } catch (ConflictHttpException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return to_route('clientes.index')->with('exito', 'Cliente eliminado del listado.');
    }

    public function restaurar(int $cliente, CambiarBorradoCliente $accion): RedirectResponse
    {
        Gate::authorize('restore', Cliente::class);
        try {
            $restaurado = $accion->restaurar($cliente);
        } catch (ConflictHttpException $exception) {
            return to_route('clientes.papelera')->with('error', $exception->getMessage());
        }

        return to_route('clientes.show', $restaurado)->with('exito', 'Cliente restaurado.');
    }
}
