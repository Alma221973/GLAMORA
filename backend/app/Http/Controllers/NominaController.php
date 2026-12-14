<?php

namespace App\Http\Controllers;

use App\Actions\GestionarNomina;
use App\Models\CondicionSalarial;
use App\Models\Empleado;
use App\Models\Nomina;
use App\Models\PeriodoNomina;
use App\Support\ComprobantePdf;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class NominaController extends Controller
{
    public function __construct(private GestionarNomina $gestion) {}

    public function index(Request $request)
    {
        return $this->listado($request);
    }

    public function papelera(Request $request)
    {
        return $this->listado($request, true);
    }

    private function listado(Request $request, bool $papelera = false)
    {
        $datos = $request->validate([
            'q' => 'nullable|string|max:100', 'empleado_id' => 'nullable|integer|min:1',
            'periodo_nomina_id' => 'nullable|integer|min:1', 'estado' => ['nullable', Rule::in(Nomina::ESTADOS)],
            'vista' => 'nullable|in:historial', 'per_page' => 'nullable|in:10,20,50', 'page' => 'nullable|integer|min:1',
        ], $this->mensajes());
        $texto = $datos['q'] ?? null;
        $codigo = ! $request->is('api/*') && $texto
            ? Empleado::idDeReferencia(trim(explode(' · ', $texto, 2)[0])) : null;
        $consulta = Nomina::with('empleado', 'periodo')->when($papelera, fn ($q) => $q->onlyTrashed())
            ->when($codigo, fn ($q, $id) => $q->where('empleado_id', $id))
            ->when($texto && !$codigo, fn ($q) => $q->whereHas('empleado', fn ($q) => $q->whereLike('nombre', '%'.$texto.'%')))
            ->when($datos['empleado_id'] ?? null, fn ($q, $id) => $q->where('empleado_id', $id))
            ->when($datos['periodo_nomina_id'] ?? null, fn ($q, $id) => $q->where('periodo_nomina_id', $id));

        $pendientes = $request->is('api/*') || $papelera ? collect() : (clone $consulta)
            ->whereIn('estado', ['borrador', 'aprobada'])
            ->selectRaw('estado, COUNT(*) as cantidad')->groupBy('estado')->pluck('cantidad', 'estado');
        $nominas = $consulta->when(($datos['vista'] ?? null) === 'historial' && ! $request->is('api/*'), fn ($q) => $q->whereIn('estado', ['pagada', 'sin_saldo', 'anulada']))
            ->when($datos['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->latest('id')->paginate($datos['per_page'] ?? 10)->appends($datos);

        return $request->is('api/*')
            ? response()->json($nominas->through(fn ($nomina) => $this->datosNomina($nomina)))
            : view('nominas.index', compact('nominas', 'papelera', 'pendientes') + $this->opciones());
    }

    public function create()
    {
        return view('nominas.form', ['nomina' => null] + $this->opciones(true));
    }

    public function edit(Nomina $nomina)
    {
        abort_unless($nomina->estado === 'borrador' && $nomina->periodo->estado === 'abierto', 409, 'La nómina ya no acepta cambios.');

        return view('nominas.form', compact('nomina'));
    }

    public function store(Request $request)
    {
        $datos = $this->entradas($request, true);

        return $this->escribir($request, fn () => $this->gestion->generar($datos), 'Nómina generada.', 201);
    }

    public function update(Request $request, Nomina $nomina)
    {
        $datos = $this->entradas($request);

        return $this->escribir($request, fn () => $this->gestion->editar($nomina, $datos), 'Borrador actualizado.');
    }

    public function show(Request $request, Nomina $nomina)
    {
        $nomina->load('empleado', 'periodo', 'pagador');

        return $request->is('api/*') ? response()->json(['data' => $this->datosNomina($nomina)])
            : view('nominas.show', ['nomina' => $nomina, 'clavePago' => Str::uuid()->toString()]);
    }

    public function accion(Request $request, Nomina $nomina, string $accion)
    {
        $clave = null;
        if ($accion === 'pagar') {
            $clave = strtolower($request->validate(['clave_pago' => 'required|uuid'], $this->mensajes())['clave_pago']);
        }

        return $this->escribir($request, fn () => $this->gestion->cambiar($nomina, $accion, $clave), 'Nómina actualizada.');
    }

    public function destroy(Request $request, Nomina $nomina)
    {
        return $this->escribir($request, fn () => $this->gestion->papelera($nomina, false), 'Borrador archivado.');
    }

    public function restaurar(Request $request, int $id)
    {
        $nomina = Nomina::onlyTrashed()->findOrFail($id);

        return $this->escribir($request, fn () => $this->gestion->papelera($nomina, true), 'Borrador restaurado.');
    }

    public function comprobante(Request $request, Nomina $nomina)
    {
        abort_unless(in_array($nomina->estado, ['pagada', 'sin_saldo'], true), 404);
        $nomina->load('empleado', 'periodo', 'pagador');

        $disposicion = $request->query('vista') === 'imprimir' ? 'inline' : 'attachment';

        return response(ComprobantePdf::nomina($nomina), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposicion.'; filename="GLAMORA-nomina-'.$nomina->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function condiciones(Request $request)
    {
        $datos = $request->validate([
            'empleado_id' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:100',
            'papelera' => 'nullable|boolean', 'per_page' => 'nullable|in:10,20,50',
        ], $this->mensajes());
        if (! $request->is('api/*')) {
            $texto = trim($datos['q'] ?? '');
            $empleado = Empleado::find($datos['empleado_id'] ?? null);
            $resultados = collect();
            if ($texto !== '') {
                $codigo = Empleado::idDeReferencia($texto) ?? (ctype_digit($texto) ? (int) $texto : null);
                $literal = strtr($texto, ['!' => '!!', '%' => '!%', '_' => '!_']);
                $resultados = Empleado::query()->where(fn ($q) => $q->where(function ($nombre) use ($literal) {
                    $nombre->whereRaw("nombre LIKE ? ESCAPE '!'", [$literal])
                        ->orWhereRaw("nombre LIKE ? ESCAPE '!'", [$literal.' %'])
                        ->orWhereRaw("nombre LIKE ? ESCAPE '!'", ['% '.$literal])
                        ->orWhereRaw("nombre LIKE ? ESCAPE '!'", ['% '.$literal.' %']);
                })
                    ->when($codigo, fn ($q, $id) => $q->orWhereKey($id)))
                    ->orderBy('nombre')->limit(21)->get();
                if (! $empleado && $resultados->count() === 1) {
                    return to_route('nominas.condiciones', ['empleado_id' => $resultados->first()->id]);
                }
            }

            $hoy = today('America/Tegucigalpa')->toDateString();
            $historial = CondicionSalarial::where('empleado_id', $empleado?->id)->latest('vigente_desde');
            $actual = (clone $historial)->where('vigente_desde', '<=', $hoy)->first();
            $condiciones = $historial->paginate(10)->appends(['empleado_id' => $empleado?->id]);

            return view('nominas.condiciones', compact('empleado', 'resultados', 'texto', 'actual', 'condiciones'));
        }

        $condiciones = CondicionSalarial::with('empleado')
            ->when($datos['papelera'] ?? false, fn ($q) => $q->onlyTrashed())
            ->when($datos['empleado_id'] ?? null, fn ($q, $id) => $q->where('empleado_id', $id))
            ->when($datos['q'] ?? null, fn ($q, $texto) => $q->whereHas('empleado', fn ($q) => $q->whereLike('nombre', '%'.$texto.'%')))
            ->latest('vigente_desde')->latest('id')->paginate($datos['per_page'] ?? 10)->appends($datos);

        return response()->json($condiciones->through(fn ($c) => $this->datosCondicion($c)));
    }

    public function verCondicion(Request $request, CondicionSalarial $condicion)
    {
        return $request->is('api/*') ? response()->json(['data' => $this->datosCondicion($condicion->load('empleado'))])
            : redirect()->route('nominas.condiciones', ['empleado_id' => $condicion->empleado_id]);
    }

    public function guardarCondicion(Request $request, ?CondicionSalarial $condicion = null)
    {
        $reglas = [
            'vigente_desde' => ['required', 'date_format:Y-m-d'], 'salario_por_periodo' => $this->reglaImporte(),
            'porcentaje_comision' => ['required', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'numeric', 'between:0,100'],
        ];
        if ($condicion?->exists) {
            $reglas['vigente_desde'][] = 'after:'.$condicion->vigente_desde->toDateString();
        } else {
            $reglas['empleado_id'] = 'required|integer|min:1';
        }
        $datos = $request->validate($reglas, $this->mensajes());
        if ($condicion?->exists) {
            $datos['empleado_id'] = $condicion->empleado_id;
        }

        return $this->escribir($request, fn () => $this->gestion->condicion($datos), 'Nueva vigencia salarial registrada.', 201);
    }

    public function corregirCondicion(Request $request, CondicionSalarial $condicion)
    {
        $datos = $request->validate([
            'salario_por_periodo' => $this->reglaImporte(),
            'porcentaje_comision' => ['required', 'decimal:0,2', 'numeric', 'between:0,100'],
        ], $this->mensajes());

        return $this->escribir($request, fn () => $this->gestion->corregirCondicion($condicion, $datos), 'Importes actualizados.');
    }

    public function archivarCondicion(Request $request, CondicionSalarial $condicion)
    {
        return $this->escribir($request, fn () => $this->gestion->archivarCondicion($condicion, false), 'Condición programada eliminada.');
    }

    public function restaurarCondicion(Request $request, int $id)
    {
        $condicion = CondicionSalarial::onlyTrashed()->findOrFail($id);

        return $this->escribir($request, fn () => $this->gestion->archivarCondicion($condicion, true), 'Vigencia restaurada.');
    }

    public function periodos(Request $request)
    {
        $datos = $request->validate([
            'estado' => ['nullable', Rule::in(PeriodoNomina::ESTADOS)], 'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), 'after_or_equal:desde')],
            'papelera' => 'nullable|boolean', 'per_page' => 'nullable|in:10,20,50',
        ], $this->mensajes());
        if (! $request->is('api/*') && ! ($datos['papelera'] ?? false)) {
            $datos['estado'] ??= 'abierto';
        }
        $periodos = PeriodoNomina::withCount('nominas')->when($datos['papelera'] ?? false, fn ($q) => $q->onlyTrashed())
            ->when($datos['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($datos['desde'] ?? null, fn ($q, $desde) => $q->whereDate('fecha_fin', '>=', $desde))
            ->when($datos['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('fecha_inicio', '<=', $hasta))
            ->latest('fecha_inicio')->latest('id')->paginate($datos['per_page'] ?? 10)->appends($datos);

        return $request->is('api/*') ? response()->json($periodos) : view('nominas.periodos', compact('periodos'));
    }

    public function verPeriodo(Request $request, PeriodoNomina $periodo)
    {
        return $request->is('api/*') ? response()->json(['data' => $periodo->loadCount('nominas')])
            : redirect()->route('nominas.index', ['periodo_nomina_id' => $periodo->id]);
    }

    public function guardarPeriodo(Request $request)
    {
        $datos = $request->validate([
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'fecha_fin' => 'required|date_format:Y-m-d|after_or_equal:fecha_inicio',
        ], $this->mensajes());

        return $this->escribir($request, fn () => $this->gestion->periodo($datos), 'Período abierto.', 201);
    }

    public function cerrarPeriodo(Request $request, PeriodoNomina $periodo)
    {
        return $this->escribir($request, fn () => $this->gestion->cerrar($periodo), 'Período cerrado.');
    }

    public function archivarPeriodo(Request $request, PeriodoNomina $periodo)
    {
        return $this->escribir($request, fn () => $this->gestion->archivarPeriodo($periodo, false), 'Período archivado.');
    }

    public function restaurarPeriodo(Request $request, int $id)
    {
        $periodo = PeriodoNomina::onlyTrashed()->findOrFail($id);

        return $this->escribir($request, fn () => $this->gestion->archivarPeriodo($periodo, true), 'Período restaurado.');
    }

    private function opciones(bool $soloAbiertos = false): array
    {
        return [
            'empleados' => Empleado::orderBy('nombre')->get(['id', 'nombre']),
            'periodos' => PeriodoNomina::when($soloAbiertos, fn ($q) => $q->where('estado', 'abierto'))->latest('fecha_inicio')->get(),
        ];
    }

    private function entradas(Request $request, bool $crear = false): array
    {
        $reglas = [
            'base_comisionable' => $this->reglaImporte(),
            'deducciones' => $this->reglaImporte(),
            'motivo_deduccion' => ['nullable', 'string', 'max:255',
                Rule::requiredIf(fn () => preg_match('/[1-9]/', is_scalar($request->input('deducciones')) ? (string) $request->input('deducciones') : '') === 1)],
        ];
        if ($crear) {
            $reglas += ['empleado_id' => 'required|integer|min:1', 'periodo_nomina_id' => 'required|integer|min:1'];
        }

        return $request->validate($reglas, $this->mensajes());
    }

    private function reglaImporte(): array
    {
        return ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'];
    }

    private function mensajes(): array
    {
        return [
            'required' => 'Completa el campo :attribute.', 'regex' => 'Escribe un importe no negativo con hasta dos decimales.',
            'after' => 'Selecciona una fecha posterior a la vigencia actual.', 'after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
            'date_format' => 'Escribe una fecha válida (AAAA-MM-DD).', 'uuid' => 'La clave de pago debe ser un UUID válido.',
            'motivo_deduccion.required' => 'Indica el motivo de la deducción.', 'porcentaje_comision.between' => 'El porcentaje debe estar entre 0 y 100.',
        ];
    }

    private function datosCondicion(CondicionSalarial $c): array
    {
        return [
            'id' => $c->id, 'empleado_id' => $c->empleado_id, 'empleado' => $c->empleado?->nombre,
            'vigente_desde' => $c->vigente_desde->toDateString(), 'salario_por_periodo' => $c->salario_por_periodo,
            'porcentaje_comision' => $c->porcentaje_comision,
        ];
    }

    private function datosNomina(Nomina $n): array
    {
        return [
            'id' => $n->id, 'empleado_id' => $n->empleado_id, 'empleado' => $n->empleado?->nombre,
            'periodo_nomina_id' => $n->periodo_nomina_id, 'estado' => $n->estado,
            'salario_base' => $n->salario_base, 'base_comisionable' => $n->base_comisionable, 'porcentaje_comision' => $n->porcentaje_comision,
            'comision' => $n->comision, 'deducciones' => $n->deducciones, 'motivo_deduccion' => $n->motivo_deduccion,
            'total_neto' => $n->total_neto, 'pagado_at' => $n->pagado_at?->utc()->toIso8601String(),
        ];
    }

    private function escribir(Request $request, callable $operacion, string $mensaje, int $codigo = 200)
    {
        try {
            $resultado = $operacion();
        } catch (ConflictHttpException|UniqueConstraintViolationException $error) {
            $mensaje = $error instanceof ConflictHttpException ? $error->getMessage() : 'Ya existe un registro con estos datos.';
            if ($request->is('api/*')) {
                throw new ConflictHttpException($mensaje);
            }

            return back()->withInput()->withErrors(['nomina' => $mensaje]);
        }

        if ($request->is('api/*')) {
            if (! $resultado) {
                return response()->noContent();
            }
            $datos = match (true) {
                $resultado instanceof Nomina => $this->datosNomina($resultado),
                $resultado instanceof CondicionSalarial => $this->datosCondicion($resultado),
                default => $resultado,
            };

            return response()->json(['data' => $datos], $codigo);
        }

        return $resultado instanceof Nomina
            ? redirect()->route('nominas.show', $resultado)->with('exito', $mensaje)
            : back()->with('exito', $mensaje);
    }
}
