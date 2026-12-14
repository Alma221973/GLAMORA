<?php

namespace App\Http\Controllers;

use App\Actions\GestionarComercio;
use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Reservacion;
use App\Models\Servicio;
use App\Models\Venta;
use App\Support\ComprobantePdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ComercioController extends Controller
{
    public function __construct(private GestionarComercio $comercio) {}

    public function ventas(Request $request, bool $papelera = false)
    {
        Gate::authorize($papelera ? 'administrar' : 'operar', Venta::class);
        $query = Venta::query()->when($papelera, fn ($q) => $q->onlyTrashed())
            ->when(! $request->user()->can('administrar', Venta::class), fn ($q) => $q->where('created_by', $request->user()->id));

        return $this->listar($request, $query, Venta::ESTADOS, 'ventas', $papelera);
    }

    public function papelera(Request $request)
    {
        return $this->ventas($request, true);
    }

    public function pedidos(Request $request)
    {
        if ($request->routeIs('comercio.mis-pedidos')) {
            $grupos = ['activos' => ['listo_retiro', 'pendiente_retiro'], 'recogidos' => ['recogido'], 'cancelados' => ['cancelado']];
            $datos = $request->validate(['grupo' => 'nullable|in:activos,recogidos,cancelados', 'q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1'],
                ['q.max' => 'Busca con un máximo de 100 caracteres.']);
            $grupo = $datos['grupo'] ?? 'activos';
            $base = Pedido::whereHas('cliente', fn ($q) => $q->where('user_id', $request->user()->id))
                ->with('detalles.producto', 'venta');
            $activos = (clone $base)->whereIn('estado', $grupos['activos'])->count();
            $filas = $base->whereIn('estado', $grupos[$grupo])
                ->when($grupo === 'recogidos', fn ($q) => $q->whereHas('venta', fn ($v) => $v->where('estado', 'finalizada')))
                ->when(filled($datos['q'] ?? null), fn ($q) => $q->whereHas('detalles',
                    fn ($detalle) => $detalle->whereLike('nombre_acordado', '%'.$datos['q'].'%')))
                ->orderByRaw("case estado when 'listo_retiro' then 0 when 'pendiente_retiro' then 1 else 2 end")
                ->latest('id')->paginate(10)->appends($datos);

            return view('comercio.mis-pedidos', compact('filas', 'grupo', 'activos'));
        }

        $query = Pedido::query();
        if ($request->user()->role === UserRole::Cliente) {
            $query->where('cliente_id', $this->ficha($request)->id);
        } else {
            Gate::authorize('operar', Venta::class);
        }

        return $this->listar($request, $query, Pedido::ESTADOS, 'pedidos');
    }

    private function listar(Request $request, $query, array $estados, string $tipo, bool $papelera = false)
    {
        $datos = $request->validate(['q' => 'nullable|string|max:100', 'estado' => ['nullable', Rule::in($estados)],
            'desde' => 'nullable|date_format:Y-m-d', 'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), 'after_or_equal:desde')],
            'page' => 'nullable|integer|min:1', 'per_page' => 'nullable|in:10,20,50']);
        $zona = 'America/Tegucigalpa';
        if ($tipo === 'pedidos' && ! $request->is('api/*')) {
            $query->with('venta:id,pedido_id,estado');
        }
        $filas = $query->with($request->is('api/*') ? 'cliente' : 'cliente.usuario')
            ->when($datos['q'] ?? null, function ($q, $texto) {
                if ($clienteId = Cliente::idDeReferencia($texto)) {
                    return $q->where('cliente_id', $clienteId);
                }
                if ($id = $q->getModel()::idDeReferencia($texto)) {
                    return $q->whereKey($id);
                }

                return $q->where(fn ($filtro) => $filtro
                    ->where('id', ctype_digit($texto) && strlen($texto) < 19 ? $texto : 0)
                    ->orWhereHas('cliente', fn ($cliente) => $cliente->whereLike('nombre', '%'.$texto.'%')));
            })
            ->when($datos['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($datos['desde'] ?? null, fn ($q, $fecha) => $q->where('created_at', '>=', CarbonImmutable::parse($fecha, $zona)->utc()))
            ->when($datos['hasta'] ?? null, fn ($q, $fecha) => $q->where('created_at', '<', CarbonImmutable::parse($fecha, $zona)->addDay()->utc()))
            ->latest('id')->paginate($datos['per_page'] ?? 10)->appends($datos);

        return $request->is('api/*') ? response()->json($filas->through(fn ($fila) => $fila->only(['id', 'estado', 'total', 'created_at'])))
            : view('comercio.lista', compact('filas', 'tipo', 'estados', 'papelera'));
    }

    public function venta(Request $request, Venta $venta)
    {
        Gate::authorize('view', $venta);

        return $this->fichaVenta($request, $venta);
    }

    public function pedido(Request $request, Pedido $pedido)
    {
        $this->verPedido($request, $pedido);
        if (! $request->is('api/*')) {
            $pedido->load('cliente.usuario');
        }
        $pedido->load($request->is('api/*') ? 'detalles' : 'detalles.producto', 'venta');
        $data = $pedido->only(['id', 'estado', 'total']) + [
            'detalles' => $pedido->detalles->map->only(['producto_id', 'nombre_acordado', 'cantidad', 'precio_unitario']),
            'venta_id' => $pedido->venta?->id,
        ];

        return $request->is('api/*') ? response()->json(['data' => $data])
            : view('comercio.detalle', ['registro' => $pedido, 'tipo' => 'pedidos', 'clave' => Str::uuid()->toString()]);
    }

    public function pos(Request $request, ?Venta $venta = null)
    {
        Gate::authorize('operar', Venta::class);
        if ($venta?->exists) {
            Gate::authorize('view', $venta);
            abort_unless($venta->estado === 'borrador', 409);
        }
        $venta = $venta?->exists ? $venta->load('detalles') : null;
        $productos = Producto::where('estado', 'activo')->orderBy('nombre')->get();
        $servicios = Servicio::where('estado', 'activo')->orderBy('nombre')->get();
        $campos = $request->user()->can('viewAny', Cliente::class) ? ['id', 'nombre', 'telefono', 'user_id'] : ['id', 'nombre'];
        $clientes = Cliente::with('usuario')->orderBy('nombre')->get($campos);

        $citas = ! $request->user()->permite('reservaciones:leer') ? collect() : Reservacion::where('estado', 'completada')
            ->whereDoesntHave('venta', fn ($q) => $q->withTrashed()
                ->when($venta, fn ($q) => $q->whereKeyNot($venta->id)))
            ->with(['detalles.servicio' => fn ($q) => $q->withTrashed()->select('id', 'nombre')])
            ->latest('inicio_at')->get(['id', 'cliente_id', 'inicio_at'])
            ->filter(fn ($cita) => $request->user()->can('view', $cita));
        if (! $venta && $request->filled('cita') && ! $citas->contains('id', $request->integer('cita'))) {
            return to_route('comercio.ventas')->with('error', 'La cita ya no está disponible para cobrar. Revisa las ventas existentes.');
        }
        if ($venta?->reservacion_id && ! $citas->contains('id', $venta->reservacion_id)) {
            abort(403, 'No puedes editar la cita vinculada.');
        }

        return view('comercio.pos', compact('productos', 'servicios', 'venta', 'clientes', 'citas') + ['clave' => Str::uuid()->toString()]);
    }

    public function guardarVenta(Request $request, ?Venta $venta = null)
    {
        Gate::authorize('operar', Venta::class);
        $venta = $venta?->exists ? $venta : null;
        if ($venta) {
            Gate::authorize('view', $venta);
        }
        $datos = $request->validate([
            'cliente_id' => 'nullable|integer|min:1', 'reservacion_id' => 'nullable|integer|min:1',
            'clave_solicitud' => [$venta ? 'nullable' : 'required', 'uuid'], 'items' => 'nullable|array|list|max:20',
            'items.*' => 'array:tipo,id,cantidad', 'items.*.tipo' => 'required|in:producto,servicio',
            'items.*.id' => 'required|integer|min:1', 'items.*.cantidad' => 'required|integer|between:1,1000',
        ], ['required' => 'Completa el campo :attribute.', 'items.*.cantidad.between' => 'La cantidad debe ser de 1 a 1000 unidades.']);
        $datos['items'] = $this->normalizar($datos['items'] ?? []);

        return $this->escribir($request, fn () => $this->comercio->borrador($datos, $venta), $venta ? 200 : 201);
    }

    public function carrito(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Cliente, 403);
        $carrito = $request->session()->get('carrito_glamora', []);
        $productos = Producto::where('estado', 'activo')->whereKey(array_keys($carrito))->get()->keyBy('id');
        $clave = $request->session()->get('clave_pedido');
        if (! $clave) {
            $clave = Str::uuid()->toString();
            $request->session()->put('clave_pedido', $clave);
        }

        $resumen = $this->resumenCarrito($carrito, $productos);

        return view('comercio.carrito', compact('carrito', 'productos', 'clave', 'resumen'));
    }

    private function resumenCarrito(array $carrito, iterable $productos): array
    {
        $total = 0;
        $subtotales = [];
        $disponible = count($carrito) > 0;
        foreach ($productos as $producto) {
            $cantidad = $carrito[$producto->id];
            $importe = GestionarComercio::centavos($producto->precio) * $cantidad;
            $subtotales[$producto->id] = GestionarComercio::importe($importe);
            $total += $importe;
            if ($cantidad > $producto->existencia - $producto->reservadas) {
                $disponible = false;
            }
        }

        return [
            'unidades' => array_sum($carrito),
            'subtotales' => $subtotales,
            'total' => GestionarComercio::importe($total),
            'disponible' => $disponible && count($subtotales) === count($carrito),
        ];
    }

    public function actualizarCarrito(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Cliente, 403);
        if ($request->boolean('quitar')) {
            $request->merge(['cantidad' => 0]);
        }
        $datos = $request->validate(['producto_id' => 'required|integer|min:1', 'cantidad' => 'required|integer|between:0,1000', 'agregar' => 'nullable|boolean']);
        $carrito = $request->session()->get('carrito_glamora', []);
        $id = (int) $datos['producto_id'];
        $cantidad = (int) $datos['cantidad'] + (! empty($datos['agregar']) ? ($carrito[$id] ?? 0) : 0);
        if ($cantidad === 0) {
            unset($carrito[$id]);
        } else {
            $p = Producto::where('estado', 'activo')->findOrFail($id);
            if ($cantidad > min(1000, $p->existencia - $p->reservadas) || (! isset($carrito[$id]) && count($carrito) >= 20)) {
                throw ValidationException::withMessages(['carrito' => $cantidad > $p->existencia - $p->reservadas
                    ? 'No hay suficientes unidades disponibles.' : 'Puedes elegir hasta 20 productos distintos.']);
            }
            $carrito[$id] = $cantidad;
        }
        $request->session()->put('carrito_glamora', $carrito);
        if ($request->expectsJson()) {
            $productos = Producto::where('estado', 'activo')->whereKey(array_keys($carrito))->get();
            $clave = (string) Str::uuid();
            $request->session()->put('clave_pedido', $clave);

            return response()->json($this->resumenCarrito($carrito, $productos) + [
                'cantidad' => $cantidad, 'clave' => $clave,
            ])->header('Cache-Control', 'private, no-store');
        }
        $request->session()->forget('clave_pedido');

        if ($request->boolean('volver_tienda') && !empty($datos['agregar']) && $cantidad > 0) {
            return to_route('productos.catalogo')->with('exito', $p->nombre.' se agregó a tu carrito.');
        }

        return back()->with('exito', 'Carrito actualizado.');
    }

    public function crearPedido(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Cliente, 403);
        $cliente = $this->ficha($request);
        if (! $request->is('api/*')) {
            $carrito = $request->session()->get('carrito_glamora', []);
            if (! $carrito && $request->session()->has(['pedido_clave_anterior', 'pedido_anterior'])
                && $request->input('clave_solicitud') === $request->session()->get('pedido_clave_anterior')) {
                return redirect()->route('comercio.mis-pedidos.show', $request->session()->get('pedido_anterior'));
            }
            $request->merge(['items' => collect($carrito)->map(fn ($cantidad, $id) => ['id' => $id, 'cantidad' => $cantidad])->values()->all()]);
        }
        $datos = $request->validate(['clave_solicitud' => 'required|uuid', 'items' => 'required|array|list|min:1|max:20',
            'items.*' => 'array:id,cantidad', 'items.*.id' => 'required|integer|min:1', 'items.*.cantidad' => 'required|integer|between:1,1000'],
            ['items.required' => 'Agrega al menos un producto al carrito.']);

        return $this->escribir($request, function () use ($cliente, $datos, $request) {
            $pedido = $this->comercio->pedir($cliente->id, $this->normalizar($datos['items']), $datos['clave_solicitud']);
            if (! $request->is('api/*')) {
                $request->session()->forget(['carrito_glamora', 'clave_pedido']);
                $request->session()->put(['pedido_clave_anterior' => $datos['clave_solicitud'], 'pedido_anterior' => $pedido->id]);
            }

            return $pedido;
        }, 201);
    }

    public function cambiarPedido(Request $request, Pedido $pedido, string $accion)
    {
        if ($accion === 'cancelar') {
            $this->verPedido($request, $pedido);
        } else {
            Gate::authorize('operar', Venta::class);
        }
        $estado = match ($accion) {
            'cancelar' => 'cancelado', 'preparar' => 'listo_retiro', default => abort(404)
        };

        return $this->escribir($request, fn () => $this->comercio->cambiarPedido($pedido->id, $estado));
    }

    public function cobrarVenta(Request $request, Venta $venta)
    {
        Gate::authorize('operar', Venta::class);
        Gate::authorize('view', $venta);

        return $this->cobrar($request, $venta->id, false);
    }

    public function cobrarPedido(Request $request, Pedido $pedido)
    {
        Gate::authorize('operar', Venta::class);

        return $this->cobrar($request, $pedido->id, true);
    }

    private function cobrar(Request $request, int $id, bool $retiro)
    {
        $datos = $request->validate(['clave_solicitud' => 'required|uuid', 'cobros' => 'required|array|list|size:1',
            'cobros.*' => 'array:metodo,monto', 'cobros.*.metodo' => 'required|in:efectivo,tarjeta,transferencia',
            'cobros.*.monto' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'numeric', 'gt:0']], [
                'cobros.required' => 'Selecciona un método de pago.', 'cobros.size' => 'Selecciona un solo método de pago.',
                'cobros.*.metodo.required' => 'Selecciona un método de pago.', 'cobros.*.monto.regex' => 'Usa un importe con máximo dos decimales.',
            ]);
        $normalizados = array_map(fn ($c) => ['metodo' => $c['metodo'], 'monto' => GestionarComercio::importe(GestionarComercio::centavos((string) $c['monto']))], $datos['cobros']);

        return $this->escribir($request, fn () => $this->comercio->cobrar($id, $retiro, $datos['clave_solicitud'], $normalizados));
    }

    public function anular(Request $request, Venta $venta)
    {
        Gate::authorize('administrar', Venta::class);
        $d = $request->validate(['motivo' => 'required|string|max:255', 'devolver' => 'nullable|boolean', 'reversion_confirmada' => 'accepted'],
            ['reversion_confirmada.accepted' => 'Confirma la reversión antes de anular la venta.']);

        return $this->escribir($request, fn () => $this->comercio->anular($venta->id, $d['motivo'], (bool) ($d['devolver'] ?? false)));
    }

    public function eliminarPedido(Pedido $pedido)
    {
        Gate::authorize('administrar', Venta::class);
        $this->comercio->archivarPedidoCancelado($pedido->id);

        return to_route('comercio.pedidos')->with('exito', 'Pedido cancelado eliminado del listado.');
    }

    public function eliminar(Request $request, Venta $venta)
    {
        Gate::authorize('administrar', Venta::class);
        $this->comercio->papelera($venta->id, false);

        return $request->is('api/*') ? response()->noContent() : redirect()->route('comercio.ventas')->with('exito', 'Venta eliminada del listado.');
    }

    public function restaurar(Request $request, int $id)
    {
        Gate::authorize('administrar', Venta::class);
        $this->comercio->papelera($id, true);

        return $request->is('api/*') ? response()->noContent() : back()->with('exito', 'Venta restaurada.');
    }

    public function pagos(Request $request, Venta $venta)
    {
        Gate::authorize('view', $venta);
        $f = $request->validate(['tipo' => 'nullable|in:cobro,reversion', 'metodo' => 'nullable|in:efectivo,tarjeta,transferencia', 'per_page' => 'nullable|in:10,20,50']);

        return response()->json($venta->pagos()->select(['id', 'metodo', 'tipo', 'monto', 'registrado_at', 'pago_origen_id'])
            ->when($f['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo', $tipo))->when($f['metodo'] ?? null, fn ($q, $metodo) => $q->where('metodo', $metodo))
            ->latest('id')->paginate($f['per_page'] ?? 10)->appends($f));
    }

    public function factura(Request $request, Pedido $pedido)
    {
        $this->verPedido($request, $pedido);
        abort_unless($pedido->estado === 'recogido', 404);
        $venta = $pedido->venta()->where('estado', 'finalizada')->firstOrFail();
        Gate::authorize('view', $venta);
        $venta->load('detalles', 'pagos');

        return response()->view('comercio.factura', compact('venta'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function facturaCita(Venta $venta)
    {
        Gate::authorize('view', $venta);
        abort_unless($venta->estado === 'finalizada' && $venta->reservacion?->estado === 'completada'
            && $venta->reservacion->cliente_id === $venta->cliente_id && !$venta->reservacion->trashed(), 404);
        $venta->load('detalles', 'pagos');

        return response()->view('comercio.factura', compact('venta'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function comprobante(Venta $venta)
    {
        Gate::authorize('view', $venta);
        abort_if($venta->estado === 'borrador', 404);
        $venta->load('detalles', 'pagos');
        $cliente = auth()->user()->role === UserRole::Cliente;
        $archivo = $cliente ? 'GLAMORA-comprobante' : 'GLAMORA-venta-'.$venta->id;
        $disposicion = request()->boolean('imprimir') ? 'inline' : 'attachment';

        return response(ComprobantePdf::factura($venta), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => $disposicion.'; filename="'.$archivo.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function ficha(Request $request): Cliente
    {
        $cliente = Cliente::where('user_id', $request->user()->id)->first();
        abort_unless($cliente, 403, 'Completa tu ficha en Reservaciones o solicita la vinculación en recepción.');

        return $cliente;
    }

    private function verPedido(Request $request, Pedido $pedido): void
    {
        if ($request->user()->role === UserRole::Cliente) {
            abort_unless($pedido->cliente_id === $this->ficha($request)->id, 403);
        } else {
            Gate::authorize('operar', Venta::class);
        }
    }

    private function normalizar(array $items): array
    {
        $lineas = [];
        foreach ($items as $item) {
            $id = (int) $item['id'];
            $tipo = $item['tipo'] ?? 'producto';
            $clave = $tipo.':'.$id;
            $cantidad = (int) $item['cantidad'] + ($lineas[$clave]['cantidad'] ?? 0);
            if ($cantidad > 1000) {
                throw ValidationException::withMessages(['items' => 'El máximo por artículo es de 1000 unidades.']);
            }
            $lineas[$clave] = ['tipo' => $tipo, 'id' => $id, 'cantidad' => $cantidad];
        }
        ksort($lineas);

        return array_values($lineas);
    }

    private function fichaVenta(Request $request, Venta $venta, int $codigo = 200)
    {
        $venta->load('detalles', 'pagos');
        if (! $request->is('api/*')) {
            $venta->load('cliente.usuario', 'detalles.producto', 'detalles.servicio');
        }
        $d = $venta->only(['id', 'estado', 'total', 'pedido_id', 'reservacion_id', 'vendida_at']) + [
            'detalles' => $venta->detalles->map->only(['producto_id', 'servicio_id', 'nombre_acordado', 'cantidad', 'precio_unitario']),
            'pagos' => $venta->pagos->map->only(['id', 'metodo', 'tipo', 'monto', 'registrado_at']),
        ];

        return $request->is('api/*') ? response()->json(['data' => $d], $codigo)
            : view('comercio.detalle', ['registro' => $venta, 'tipo' => 'ventas', 'clave' => Str::uuid()->toString()]);
    }

    private function escribir(Request $request, callable $operacion, int $codigo = 200)
    {
        try {
            $registro = $operacion();
        } catch (UniqueConstraintViolationException $e) {
            return $this->conflictoRespuesta($request, new ConflictHttpException('La operación o su referencia ya existe.', $e));
        } catch (ConflictHttpException $e) {
            return $this->conflictoRespuesta($request, $e);
        }
        if ($registro instanceof Venta) {
            if ($request->is('api/*')) {
                return $this->fichaVenta($request, $registro, $codigo === 201 && ! $registro->wasRecentlyCreated ? 200 : $codigo);
            }

            return redirect()->route('comercio.ventas.show', $registro)->with('exito', match ($registro->estado) {
                'borrador' => 'Venta guardada. Confirma el pago para completar el cobro.',
                'finalizada' => $registro->pedido_id ? 'Pedido cobrado y entregado.' : 'Cobro registrado.',
                default => 'Venta anulada.',
            });
        }
        if ($request->is('api/*')) {
            return response()->json(['data' => $registro->only(['id', 'estado', 'total'])], $codigo === 201 && ! $registro->wasRecentlyCreated ? 200 : $codigo);
        }

        return redirect()->route($request->user()->role === UserRole::Cliente ? 'comercio.mis-pedidos.show' : 'comercio.pedidos.show',$registro)->with('exito',match ($registro->estado) {
            'listo_retiro' => 'Pedido listo. Registra el cobro cuando entregues los productos.',
            'cancelado' => 'Pedido cancelado. Se liberaron las unidades apartadas.',
            default => 'Pedido actualizado.',
        });
    }

    private function conflictoRespuesta(Request $request, ConflictHttpException $error)
    {
        if ($request->is('api/*')) {
            throw $error;
        }

        return back()->withInput()->withErrors(['comercio' => $error->getMessage()]);
    }
}
