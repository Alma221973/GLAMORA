<?php

namespace App\Http\Controllers;

use App\Actions\GestionarFidelidad;
use App\Actions\GestionarValoracion;
use App\Models\Cliente;
use App\Models\Servicio;
use App\Models\DetalleReservacion;
use App\Models\MovimientoFidelidad;
use App\Models\UsoBeneficioCumpleanos;
use App\Models\ValoracionServicio;
use App\Models\Venta;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class FidelidadController extends Controller
{
    public function __construct(private GestionarFidelidad $fidelidad, private GestionarValoracion $valoraciones) {}

    public function tarjeta(Request $request)
    {
        $cliente = $this->cliente($request);
        $saldo = $this->fidelidad->saldo($cliente);
        $cumpleanos = $this->fidelidad->cumpleanos($cliente);
        $beneficios = config('fidelidad.beneficios');
        $movimientos = MovimientoFidelidad::where('cliente_id', $cliente->id)->latest('id')->paginate(10, pageName: 'movimientos');
        if ($request->is('api/*')) {
            $valoraciones = ValoracionServicio::whereHas('reservacion', fn ($q) => $q->where('cliente_id', $cliente->id))
                ->with('servicio')->latest('id')->paginate(10, pageName: 'valoraciones');
            $elegibles = DetalleReservacion::whereHas('reservacion', fn ($q) => $q->where('cliente_id', $cliente->id)->where('estado', 'completada'))
                ->porValorar()
                ->select('reservacion_id', 'servicio_id')->distinct()->with('servicio')->orderByDesc('reservacion_id')->orderBy('servicio_id')
                ->paginate(10, pageName: 'elegibles');
            return response()->json([
                'saldo' => $saldo, 'cumpleanos' => $cumpleanos, 'beneficios' => $beneficios,
                'movimientos' => $movimientos->through(fn ($m) => $m->only(['id', 'tipo', 'puntos', 'beneficio_nombre', 'created_at'])),
                'valoraciones' => $valoraciones->through(fn ($v) => $this->datosValoracion($v)),
                'servicios_elegibles' => $elegibles->through(fn ($e) => $e->only(['reservacion_id', 'servicio_id']) + ['servicio' => $e->servicio?->nombre]),
            ]);
        }

        $fotos = \App\Models\Servicio::where('estado', 'activo')
            ->whereIn('nombre', array_column($beneficios, 'nombre'))->get()->keyBy('nombre');

        return response()->view('fidelidad.tarjeta', compact('cliente', 'saldo', 'cumpleanos', 'beneficios', 'movimientos', 'fotos'));
    }

    public function valorar(Request $request)
    {
        $cliente = $this->cliente($request);
        $datos = $request->validate([
            'reservacion_id' => 'required|integer|min:1', 'servicio_id' => 'required|integer|min:1',
            'estrellas' => 'required|integer|between:1,5', 'comentario' => 'nullable|string|max:500',
        ], ['estrellas.between' => 'Selecciona de 1 a 5 estrellas.', 'comentario.max' => 'El comentario admite hasta 500 caracteres.']);

        return $this->escribir($request, fn () => $this->datosValoracion($this->valoraciones->crear($cliente, $datos)), '¡Gracias por compartir tu experiencia!', 201);
    }

    public function moderar(Request $request, ValoracionServicio $valoracion)
    {
        Gate::authorize('administrar', ValoracionServicio::class);
        $datos = $request->validate([
            'estado' => 'required|in:publicada,oculta',
            'motivo_moderacion' => 'nullable|required_if:estado,oculta|string|max:255',
        ], ['motivo_moderacion.required_if' => 'Indica el motivo para ocultar la valoración.']);

        return $this->escribir($request, fn () => $this->datosValoracion($this->valoraciones->moderar($valoracion, $datos)), 'Moderación guardada.');
    }

    public function caja(Request $request, Venta $venta)
    {
        Gate::authorize('confirmarBeneficios', [ValoracionServicio::class, $venta]);
        $cliente = Cliente::findOrFail($venta->cliente_id);
        $saldo = $this->fidelidad->saldo($cliente);
        $cumpleanos = $this->fidelidad->cumpleanos($cliente);
        unset($cumpleanos['saludo']);
        $beneficios = config('fidelidad.beneficios');
        $canje = MovimientoFidelidad::where('venta_id', $venta->id)->where('tipo', 'canje')->with('reversion')->first();
        $uso = UsoBeneficioCumpleanos::where('venta_id', $venta->id)->first();
        $elegible = $venta->estado === 'finalizada' && $venta->vendida_at?->gte(CarbonImmutable::parse(config('fidelidad.activacion_utc'), 'UTC'));

        return $request->is('api/*')
            ? response()->json(['saldo_disponible' => $saldo['disponible'], 'cumpleanos' => $cumpleanos, 'beneficios' => $beneficios,
                'elegible' => $elegible, 'canje' => $canje?->only(['beneficio_nombre', 'puntos']), 'uso_cumpleanos' => $uso?->only(['beneficio_nombre', 'estado'])])
            : response()->view('fidelidad.caja', compact('cliente', 'venta', 'saldo', 'cumpleanos', 'beneficios', 'canje', 'uso', 'elegible'));
    }

    public function beneficio(Request $request, Venta $venta, string $accion)
    {
        Gate::authorize('confirmarBeneficios', [ValoracionServicio::class, $venta]);
        if ($accion === 'compensar') {
            Gate::authorize('administrar', ValoracionServicio::class);
            $request->validate(['cortesia_no_entregada' => 'accepted']);
        }

        $codigo = $accion === 'canjear' ? $request->validate([
            'beneficio' => ['required', Rule::in(array_keys(config('fidelidad.beneficios')))],
        ])['beneficio'] : null;

        return $this->escribir($request, function () use ($venta, $accion, $codigo) {
            $registro = match ($accion) {
                'canjear' => $this->fidelidad->canjear($venta, $codigo),
                'cumpleanos' => $this->fidelidad->usarCumpleanos($venta),
                'compensar' => $this->fidelidad->compensarCanje($venta),
                default => abort(404),
            };

            return $registro->only(['id', 'venta_id', 'tipo', 'puntos', 'estado', 'beneficio_nombre']);
        }, 'Beneficio actualizado.');
    }

    public function historial(Request $request, string $seccion = 'movimientos')
    {
        Gate::authorize('administrar', ValoracionServicio::class);
        $datos = $request->validate([
            'q' => 'nullable|string|max:100', 'filtro' => ['nullable', Rule::in($this->filtros($seccion))],
            'fecha' => 'nullable|date_format:Y-m-d',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), 'after_or_equal:desde')],
            'per_page' => 'nullable|in:10,20,50', 'page' => 'nullable|integer|min:1',
            'servicio_id' => 'nullable|integer|min:1',
        ]);
        $consulta = match ($seccion) {
            'movimientos' => MovimientoFidelidad::with('cliente'),
            'cumpleanos' => UsoBeneficioCumpleanos::with('cliente'),
            'valoraciones' => ValoracionServicio::with('servicio', 'reservacion.cliente')
                ->when($datos['servicio_id'] ?? null, fn ($q, $id) => $q->where('servicio_id', $id)),
            default => abort(404),
        };
        if (! $request->is('api/*')) {
            $consulta->with($seccion === 'valoraciones' ? 'reservacion.cliente.usuario' : 'cliente.usuario');
            if ($seccion !== 'valoraciones') {
                $consulta->with('venta');
            }
            if ($seccion === 'movimientos') {
                $consulta->with('venta.detalles')->addSelect([
                    'puntos_anteriores' => MovimientoFidelidad::withTrashed()
                        ->from('movimientos_fidelidad as anteriores')
                        ->selectRaw('COALESCE(SUM(anteriores.puntos), 0)')
                        ->whereColumn('anteriores.cliente_id', 'movimientos_fidelidad.cliente_id')
                        ->whereColumn('anteriores.id', '<', 'movimientos_fidelidad.id'),
                ]);
            }
        }

        if ($fecha = $datos['fecha'] ?? null) {
            $dia = CarbonImmutable::parse($fecha, 'America/Tegucigalpa');
            $consulta->where('created_at', '>=', $dia->utc())->where('created_at', '<', $dia->addDay()->utc());
        }

        $registros = $consulta->when($datos['q'] ?? null, fn ($q, $texto) => $q->whereHas(
            $seccion === 'valoraciones' ? 'reservacion.cliente' : 'cliente', fn ($q) => $q->whereLike('nombre', '%'.$texto.'%')))
            ->when($datos['filtro'] ?? null, fn ($q, $estado) => $q->where($seccion === 'movimientos' ? 'tipo' : 'estado', $estado))
            ->when($datos['desde'] ?? null, fn ($q, $fecha) => $q->where('created_at', '>=', CarbonImmutable::parse($fecha, 'America/Tegucigalpa')->utc()))
            ->when($datos['hasta'] ?? null, fn ($q, $fecha) => $q->where('created_at', '<', CarbonImmutable::parse($fecha, 'America/Tegucigalpa')->addDay()->utc()))
            ->latest('id')->paginate($datos['per_page'] ?? 10)->appends($datos);
        $filtros = $this->filtros($seccion);

        if ($request->is('api/*')) {
            return response()->json($registros->through(fn ($r) => ($r instanceof ValoracionServicio ? $this->datosValoracion($r)
                : $r->only(['id', 'venta_id', 'tipo', 'puntos', 'estado', 'anio', 'beneficio_nombre', 'created_at']))
                + ['cliente' => ($seccion === 'valoraciones' ? $r->reservacion?->cliente : $r->cliente)?->nombre]));
        }

        $servicios = $seccion === 'valoraciones'
            ? Servicio::withTrashed()->whereIn('id', ValoracionServicio::select('servicio_id'))
                ->orderBy('nombre')->get(['id', 'nombre', 'categoria'])
            : collect();

        return response()->view('fidelidad.historial', compact('registros', 'filtros', 'seccion', 'servicios'));
    }

    private function filtros(string $seccion): array
    {
        return match ($seccion) {
            'movimientos' => MovimientoFidelidad::TIPOS,
            'cumpleanos' => UsoBeneficioCumpleanos::ESTADOS,
            'valoraciones' => ValoracionServicio::ESTADOS,
            default => abort(404),
        };
    }

    private function cliente(Request $request): Cliente
    {
        $cliente = Cliente::where('user_id', $request->user()->id)->first();
        abort_unless($cliente, 403, 'Vincula tu ficha de cliente para usar el programa.');
        Gate::authorize('tarjeta', [ValoracionServicio::class, $cliente]);

        return $cliente;
    }

    private function datosValoracion(ValoracionServicio $v): array
    {
        return $v->only(['id', 'reservacion_id', 'servicio_id', 'estrellas', 'comentario', 'estado', 'motivo_moderacion', 'created_at'])
            + ['servicio' => $v->servicio?->nombre];
    }

    private function escribir(Request $request, callable $operacion, string $mensaje, int $codigo = 200)
    {
        try {
            $datos = $operacion();
        } catch (ConflictHttpException $error) {
            if ($request->is('api/*')) {
                throw $error;
            }

            return back()->withErrors(['fidelidad' => $error->getMessage()])->withInput();
        }

        return $request->is('api/*') ? response()->json(['data' => $datos], $codigo)
            : back()->with('exito', $mensaje);
    }
}
