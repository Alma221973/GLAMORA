<?php

namespace App\Http\Controllers\Web;

use App\Actions\GestionarEmpleado;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarEmpleadoRequest;
use App\Http\Requests\ListarEmpleadosRequest;
use App\Models\CondicionSalarial;
use App\Models\Empleado;
use App\Models\User;
use App\Queries\EmpleadoQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EmpleadoController extends Controller
{
    public function index(ListarEmpleadosRequest $request, EmpleadoQuery $query): View
    {
        return $this->listado($request, $query, papelera: false);
    }

    public function papelera(ListarEmpleadosRequest $request, EmpleadoQuery $query): View
    {
        return $this->listado($request, $query, papelera: true);
    }

    public function create(): View
    {
        Gate::authorize('manage', Empleado::class);

        return $this->formulario(new Empleado(['estado' => 'activo']));
    }

    public function store(GuardarEmpleadoRequest $request, GestionarEmpleado $accion): RedirectResponse
    {
        $empleado = $accion->guardar(new Empleado, $request->validated());

        return to_route('empleados.show', $empleado)->with('exito', 'Empleado registrado.');
    }

    public function show(Empleado $empleado): View
    {
        Gate::authorize('view', $empleado);
        $administrador = Gate::allows('manage', Empleado::class);

        if ($administrador) {
            $empleado->load('usuario:id,email');
        }

        $condicion = null;
        if ($administrador && Gate::allows('access-admin')) {
            $condicion = CondicionSalarial::where('empleado_id', $empleado->id)
                ->whereDate('vigente_desde', '<=', today('America/Tegucigalpa')->toDateString())
                ->latest('vigente_desde')->first();
        }

        return view('empleados.show', compact('empleado', 'administrador', 'condicion'));
    }

    public function edit(Empleado $empleado): View
    {
        Gate::authorize('manage', Empleado::class);

        return $this->formulario($empleado);
    }

    public function update(GuardarEmpleadoRequest $request, Empleado $empleado, GestionarEmpleado $accion): RedirectResponse
    {
        $empleado = $accion->guardar($empleado, $request->validated());

        return to_route('empleados.show', $empleado)->with('exito', 'Empleado actualizado.');
    }

    public function destroy(Empleado $empleado, GestionarEmpleado $accion): RedirectResponse
    {
        Gate::authorize('manage', Empleado::class);

        try {
            $accion->eliminar($empleado);
        } catch (ConflictHttpException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return to_route('empleados.index')->with('exito', 'Empleado enviado a la papelera.');
    }

    public function restaurar(int $empleado, GestionarEmpleado $accion): RedirectResponse
    {
        Gate::authorize('manage', Empleado::class);

        try {
            $restaurado = $accion->restaurar($empleado);
        } catch (ConflictHttpException $exception) {
            return to_route('empleados.papelera')->with('error', $exception->getMessage());
        }

        return to_route('empleados.show', $restaurado)->with('exito', 'Empleado restaurado.');
    }

    private function listado(ListarEmpleadosRequest $request, EmpleadoQuery $query, bool $papelera): View
    {
        $criterios = $request->criterios();
        $administrador = Gate::allows('manage', Empleado::class);

        return view('empleados.index', [
            'empleados' => $query->paginar($criterios, $administrador, $papelera),
            'criterios' => $criterios,
            'cantidades' => ListarEmpleadosRequest::CANTIDADES,
            'estados' => Empleado::ESTADOS,
            'administrador' => $administrador,
            'papelera' => $papelera,
        ]);
    }

    private function formulario(Empleado $empleado): View
    {
        $cuentasOcupadas = Empleado::withTrashed()->whereNotNull('user_id')
            ->when($empleado->exists, fn ($query) => $query->whereKeyNot($empleado->id))
            ->select('user_id');

        $cuentas = User::query()->conRol(UserRole::Empleado)
            ->whereNotIn('id', $cuentasOcupadas)->orderBy('email')->get(['id', 'email']);

        return view('empleados.formulario', ['empleado' => $empleado, 'cuentas' => $cuentas, 'estados' => Empleado::ESTADOS]);
    }
}
