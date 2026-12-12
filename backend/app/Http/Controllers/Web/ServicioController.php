<?php

namespace App\Http\Controllers\Web;

use App\Actions\GestionarServicio;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarServicioRequest;
use App\Http\Requests\ListarServiciosRequest;
use App\Models\Servicio;
use App\Queries\ServicioQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ServicioController extends Controller
{
    public function catalogo(ListarServiciosRequest $request, ServicioQuery $query): View
    {
        return $this->listado($request, $query, catalogo: true);
    }

    public function imagen(int $servicio): StreamedResponse
    {
        $registro = Servicio::withTrashed()->findOrFail($servicio);
        abort_unless(
            ($registro->estado === 'activo' && ! $registro->trashed()) || Gate::allows('manage', Servicio::class),
            404,
        );

        $ruta = $registro->imagen_ruta;
        abort_unless($ruta && preg_match('/\Aservicios\/[0-9a-f-]{36}\.(jpg|png|webp)\z/', $ruta), 404);
        $disco = Storage::disk('local');
        abort_unless($disco->exists($ruta), 404);

        $tipo = match (pathinfo($ruta, PATHINFO_EXTENSION)) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };

        return $disco->response($ruta, null, [
            'Content-Type' => $tipo,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function index(ListarServiciosRequest $request, ServicioQuery $query): View
    {
        return $this->listado($request, $query);
    }

    public function papelera(ListarServiciosRequest $request, ServicioQuery $query): View
    {
        return $this->listado($request, $query, papelera: true);
    }

    public function create(): View
    {
        Gate::authorize('manage', Servicio::class);

        return view('servicios.formulario', ['servicio' => new Servicio(['estado' => 'activo'])]);
    }

    public function store(GuardarServicioRequest $request, GestionarServicio $accion): RedirectResponse
    {
        try {
            $servicio = $accion->guardar(new Servicio, $request->validated());
        } catch (ConflictHttpException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return to_route('servicios.show', $servicio)->with('exito', 'Servicio registrado.');
    }

    public function show(Servicio $servicio): View
    {
        Gate::authorize('view', $servicio);

        return view('servicios.show', ['servicio' => $servicio, 'administrador' => Gate::allows('manage', Servicio::class)]);
    }

    public function edit(Servicio $servicio): View
    {
        Gate::authorize('manage', Servicio::class);

        return view('servicios.formulario', compact('servicio'));
    }

    public function update(GuardarServicioRequest $request, Servicio $servicio, GestionarServicio $accion): RedirectResponse
    {
        try {
            $servicio = $accion->guardar($servicio, $request->validated());
        } catch (ConflictHttpException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return to_route('servicios.show', $servicio)->with('exito', 'Servicio actualizado.');
    }

    public function destroy(Servicio $servicio, GestionarServicio $accion): RedirectResponse
    {
        Gate::authorize('manage', Servicio::class);
        try {
            $accion->eliminar($servicio);
        } catch (ConflictHttpException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return to_route('servicios.index')->with('exito', 'Servicio enviado a la papelera.');
    }

    public function restaurar(int $servicio, GestionarServicio $accion): RedirectResponse
    {
        Gate::authorize('manage', Servicio::class);
        try {
            $restaurado = $accion->restaurar($servicio);
        } catch (ConflictHttpException $exception) {
            return to_route('servicios.papelera')->with('error', $exception->getMessage());
        }

        return to_route('servicios.show', $restaurado)->with('exito', 'Servicio restaurado.');
    }

    private function listado(ListarServiciosRequest $request, ServicioQuery $query, bool $catalogo = false, bool $papelera = false): View
    {
        $criterios = $request->criterios();
        $administrador = ! $catalogo && Gate::allows('manage', Servicio::class);

        return view($catalogo ? 'servicios.catalogo' : 'servicios.index', [
            'servicios' => $query->paginar($criterios, ! $administrador, $papelera, conValoraciones: $catalogo),
            'categorias' => $query->categorias(! $administrador, $papelera),
            'criterios' => $criterios,
            'cantidades' => ListarServiciosRequest::CANTIDADES,
            'administrador' => $administrador,
            'rutaFiltros' => route($catalogo ? 'servicios.catalogo' : ($papelera ? 'servicios.papelera' : 'servicios.index')),
            'papelera' => $papelera,
        ]);
    }
}
