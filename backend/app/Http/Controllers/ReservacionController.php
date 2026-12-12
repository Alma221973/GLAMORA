<?php

namespace App\Http\Controllers;

use App\Actions\DisponibilidadReservacion;
use App\Actions\GestionarReservacion;
use App\Enums\UserRole;
use App\Http\Requests\GuardarReservacionRequest;
use App\Http\Resources\Api\V1\ReservacionResource;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Reservacion;
use App\Models\Servicio;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReservacionController extends Controller
{
    public function __construct(private GestionarReservacion $gestionar, private DisponibilidadReservacion $disponibilidad) {}

    public function index(Request $request, bool $papelera = false)
    {
        $usuario = $request->user();
        abort_unless($usuario->permite('reservaciones:leer'), 403);
        if ($papelera) {
            Gate::authorize('administrar', Reservacion::class);
        }
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100', 'estado' => ['nullable', Rule::in(Reservacion::ESTADOS)],
            'origen' => 'nullable|in:presencial,en_linea', 'empleado_id' => 'nullable|integer|min:1',
            'desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d',
            'per_page' => 'nullable|in:10,20,50', 'page' => 'nullable|integer|min:1',
        ]);
        if (! empty($filtros['desde']) && ! empty($filtros['hasta']) && $filtros['desde'] > $filtros['hasta']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['hasta' => 'La fecha final debe ser igual o posterior a la inicial.']);
        }

        $citas = $this->consulta($request, $papelera)
            ->when($filtros['q'] ?? null, fn ($q, $texto) => $q->where(function ($q) use ($texto, $usuario) {
                $q->where('id', ctype_digit($texto) ? $texto : 0);
                if ($usuario->role !== UserRole::Empleado) {
                    $q->orWhereHas('cliente', fn ($q) => $q->whereLike('nombre', '%'.$texto.'%'));
                }
            }))
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['origen'] ?? null, fn ($q, $origen) => $q->where('origen', $origen))
            ->when(($usuario->role !== UserRole::Empleado) ? ($filtros['empleado_id'] ?? null) : null,
                fn ($q, $id) => $q->whereHas('detalles', fn ($q) => $q->where('empleado_id', $id)))
            ->when($filtros['desde'] ?? null, fn ($q, $fecha) => $q->where('inicio_at', '>=', $this->fecha($fecha)->utc()))
            ->when($filtros['hasta'] ?? null, fn ($q, $fecha) => $q->where('inicio_at', '<', $this->fecha($fecha)->addDay()->utc()))
            ->orderByDesc('inicio_at')->orderByDesc('id')->paginate($filtros['per_page'] ?? 10)->appends($filtros);

        return $request->is('api/*') ? ReservacionResource::collection($citas)
            : view('reservaciones.index', compact('citas', 'papelera') + ['personal' => $this->personal()]);
    }

    public function papelera(Request $request)
    {
        return $this->index($request, true);
    }

    public function calendario(Request $request)
    {
        Gate::authorize('ver-agenda-interna');
        $datos = $request->validate(['fecha' => 'nullable|date_format:Y-m-d', 'vista' => 'nullable|in:dia,semana',
            'empleado_id' => 'nullable|integer|min:1']);
        $modo = $datos['vista'] ?? 'semana';
        $inicio = $this->fecha($datos['fecha'] ?? now(Reservacion::ZONA_HORARIA)->toDateString());
        $inicio = $modo === 'semana' ? $inicio->startOfWeek() : $inicio;
        $dias = $modo === 'semana' ? 7 : 1;
        $citas = $this->consulta($request)
            ->where('inicio_at', '<', $inicio->addDays($dias)->utc())->where('fin_at', '>', $inicio->utc())
            ->when(($request->user()->role !== UserRole::Empleado) ? ($datos['empleado_id'] ?? null) : null,
                fn ($q, $id) => $q->whereHas('detalles', fn ($q) => $q->where('empleado_id', $id)))
            ->orderBy('inicio_at')->orderBy('id')->get();

        return $request->is('api/*') ? ReservacionResource::collection($citas)
            : view('reservaciones.calendario', compact('citas', 'inicio', 'dias', 'modo') + ['personal' => $this->personal()]);
    }

    public function disponibles(GuardarReservacionRequest $request)
    {
        $datos = $request->validated();
        $cita = isset($datos['cita_id']) ? Reservacion::findOrFail($datos['cita_id']) : null;
        $this->autorizarEscritura($request, $cita);
        $cliente = $request->user()->role === UserRole::Cliente
            ? Cliente::where('user_id', $request->user()->id)->value('id')
            : ($cita?->cliente_id ?? $datos['cliente_id'] ?? null);
        $fecha = $this->fecha(substr($datos['inicio'], 0, 10));
        $horarios = [];

        foreach (config('reservaciones.horario_salon.'.$fecha->dayOfWeekIso, []) as [$desde, $hasta]) {
            $limite = CarbonImmutable::parse($fecha->toDateString().' '.$hasta, Reservacion::ZONA_HORARIA);
            for ($hora = CarbonImmutable::parse($fecha->toDateString().' '.$desde, Reservacion::ZONA_HORARIA); $hora < $limite; $hora = $hora->addMinutes(15)) {
                if ($hora->isPast()) {
                    continue;
                }
                try {
                    $tramos = $this->disponibilidad->tramos($hora->utc(), $datos['detalles'], $cita);
                    if ($cliente) {
                        $this->disponibilidad->comprobarCliente($cliente, $hora->utc(), end($tramos)['fin_at'], $cita);
                    }
                    $horarios[] = $hora->format('Y-m-d\TH:i');
                } catch (ConflictHttpException) {
                    // Un tramo ocupado o fuera del turno no se ofrece al usuario.
                }
            }
        }

        return response()->json(['data' => array_values(array_unique($horarios))]);
    }

    public function opciones(Request $request)
    {
        $this->autorizarEscritura($request);
        $datos = $this->profesionales()->map(fn (Empleado $empleado) => [
            'id' => $empleado->id,
            'nombre' => $empleado->nombre,
            'servicios' => $empleado->servicios->map->only(['id', 'nombre', 'precio', 'duracion_minutos']),
        ]);

        return response()->json(['data' => $datos]);
    }

    public function create(Request $request)
    {
        $this->autorizarEscritura($request);

        return $this->formulario($request);
    }

    public function store(GuardarReservacionRequest $request)
    {
        $this->autorizarEscritura($request);
        $datos = $request->validated();
        if ($request->user()->role !== UserRole::Cliente) {
            $request->validate(['cliente_id' => 'required|integer|exists:clientes,id,deleted_at,NULL']);
        }

        return $this->escribir($request, fn () => $this->gestionar->guardar($datos, $request->user()), 201);
    }

    public function show(Request $request, Reservacion $reservacion)
    {
        Gate::authorize('view', $reservacion);
        $cita = $this->consulta($request)->findOrFail($reservacion->id);

        return $request->is('api/*') ? new ReservacionResource($cita) : view('reservaciones.show', compact('cita'));
    }

    public function edit(Request $request, Reservacion $reservacion)
    {
        $this->autorizarEscritura($request, $reservacion);

        return $this->formulario($request, $reservacion);
    }

    public function update(GuardarReservacionRequest $request, Reservacion $reservacion)
    {
        $this->autorizarEscritura($request, $reservacion);

        return $this->escribir($request, fn () => $this->gestionar->guardar($request->validated(), $request->user(), $reservacion));
    }

    public function accion(Request $request, int $id, string $accion)
    {
        if (in_array($accion, ['eliminar', 'restaurar'], true)) {
            Gate::authorize('administrar', Reservacion::class);
        } elseif ($accion === 'cancelar') {
            $this->autorizarEscritura($request, Reservacion::findOrFail($id));
        } else {
            Gate::authorize('operar', Reservacion::class);
        }

        return $this->escribir($request, fn () => $this->gestionar->cambiar($id, $accion, $request->user()));
    }

    public function destroy(Request $request, int $reservacion)
    {
        return $this->accion($request, $reservacion, 'eliminar');
    }

    public function vincularCliente(Request $request, Cliente $cliente)
    {
        Gate::authorize('operar', Reservacion::class);
        abort_unless($request->user()->role !== null, 403);
        $datos = $request->validate(['correo' => 'required|email|max:254', 'titularidad_confirmada' => 'accepted'], [
            'correo.required' => 'Ingresa el correo de inicio de sesión del cliente.',
            'correo.email' => 'Ingresa un correo válido.',
            'titularidad_confirmada.accepted' => 'Confirma que verificaste la titularidad antes de vincular.',
        ]);
        $this->gestionar->vincularCliente($cliente->id, $datos['correo']);

        return $request->is('api/*') ? response()->noContent() : back()->with('exito', 'Cuenta vinculada.');
    }

    private function autorizarEscritura(Request $request, ?Reservacion $cita = null): void
    {
        if ($request->user()->role === UserRole::Cliente) {
            if ($cita) {
                Gate::authorize('view', $cita);
            }
        } else {
            Gate::authorize('operar', Reservacion::class);
        }
    }

    private function consulta(Request $request, bool $papelera = false)
    {
        $usuario = $request->user();
        $detalles = fn ($q) => $q->with(['servicio' => fn ($q) => $q->withTrashed(), 'empleado' => fn ($q) => $q->withTrashed()])
            ->when($usuario->role === UserRole::Empleado, fn ($q) => $q->whereHas('empleado', fn ($q) => $q->where('user_id', $usuario->id)))
            ->orderBy('orden');

        return Reservacion::query()->when($papelera, fn ($q) => $q->onlyTrashed())
            ->with(['detalles' => $detalles, 'cliente' => fn ($q) => $q->withTrashed()])
            ->when($usuario->role === UserRole::Cliente, fn ($q) => $q->whereHas('cliente', fn ($q) => $q->where('user_id', $usuario->id)))
            ->when($usuario->role === UserRole::Empleado,
                fn ($q) => $q->whereHas('detalles.empleado', fn ($q) => $q->where('user_id', $usuario->id)));
    }

    private function formulario(Request $request, ?Reservacion $cita = null)
    {
        $enLinea = $request->user()->role === UserRole::Cliente;
        $clientes = $enLinea || $cita ? collect() : Cliente::orderBy('nombre')->get(['id', 'nombre']);
        $empleados = $this->profesionales();
        $clave = (string) Str::uuid();
        $requiereTelefono = $enLinea && ! Cliente::where('user_id', $request->user()->id)->exists();

        $cotizados = collect();
        $sinProfesional = collect();
        if ($enLinea && ! $cita && $request->has('servicios')) {
            $seleccion = collect(app(\App\Actions\CotizarServicios::class)->calcular($request)['servicios']);
            $disponibles = $empleados->flatMap(fn ($empleado) => $empleado->servicios->modelKeys());
            [$cotizados, $sinProfesional] = $seleccion->partition(fn ($servicio) => $disponibles->contains($servicio['id']));
        }

        return view('reservaciones.form', compact('cita', 'clientes', 'empleados', 'clave', 'enLinea', 'requiereTelefono', 'cotizados', 'sinProfesional'));
    }

    private function escribir(Request $request, callable $operacion, int $codigo = 200)
    {
        try {
            $cita = $operacion();
        } catch (ConflictHttpException $error) {
            if ($request->is('api/*')) {
                throw $error;
            }

            return back()->withInput()->withErrors(['reservacion' => $error->getMessage()]);
        }

        if ($request->is('api/*')) {
            if ($codigo === 201 && $cita && ! $cita->wasRecentlyCreated) {
                $codigo = 200;
            }

            return $cita ? (new ReservacionResource($cita->load('cliente', 'detalles.servicio', 'detalles.empleado')))
                ->response()->setStatusCode($codigo) : response()->noContent();
        }

        $ruta = $request->user()->role === UserRole::Cliente ? 'reservaciones.mias' : 'reservaciones.index';

        return redirect()->route($ruta)->with('exito', 'La reservación se actualizó correctamente.');
    }

    private function fecha(string $valor): CarbonImmutable
    {
        return CarbonImmutable::parse($valor, Reservacion::ZONA_HORARIA)->startOfDay();
    }

    private function personal()
    {
        return auth()->user()->role === UserRole::Empleado || auth()->user()->role === UserRole::Cliente
            ? collect() : Empleado::orderBy('nombre')->get(['id', 'nombre']);
    }

    private function profesionales()
    {
        return Empleado::where('estado', 'activo')->whereHas('servicios', fn ($q) => $q->where('servicios.estado', 'activo'))
            ->with(['servicios' => fn ($q) => $q->where('servicios.estado', 'activo')->orderBy('nombre')])->orderBy('nombre')->get();
    }
}
