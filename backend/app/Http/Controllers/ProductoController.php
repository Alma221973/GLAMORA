<?php

namespace App\Http\Controllers;

use App\Actions\GestionarInventario;
use App\Enums\UserRole;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ProductoController extends Controller
{
    public function catalogo(Request $request)
    {
        return $this->listar($request, true);
    }

    public function index(Request $request)
    {
        Gate::authorize('operar', Venta::class);

        return $this->listar($request);
    }

    public function papelera(Request $request)
    {
        Gate::authorize('administrar', Venta::class);

        return $this->listar($request, papelera: true);
    }

    private function listar(Request $request, bool $publico = false, bool $papelera = false)
    {
        $datos = $request->validate([
            'q' => 'nullable|string|max:100', 'categoria' => 'nullable|string|max:80',
            'estado' => 'nullable|in:activo,inactivo', 'disponibilidad' => 'nullable|in:disponible,agotado',
            'per_page' => 'nullable|in:10,20,50', 'page' => 'nullable|integer|min:1',
        ]);
        $categorias = [];
        if ($publico && ! $request->is('api/*')) {
            unset($datos['per_page'], $datos['disponibilidad']);
            $categorias = Producto::where('estado', 'activo')->distinct()->orderBy('categoria')->pluck('categoria');
        }
        if ($request->routeIs('comprar')) {
            $datos = $request->validate(['producto' => 'required|integer|min:1']);
        }
        $soloActivos = $publico || ! $request->user()->can('administrar', Venta::class);
        $productos = Producto::query()->when($datos['producto'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->when($papelera, fn ($q) => $q->onlyTrashed())
            ->when($soloActivos, fn ($q) => $q->where('estado', 'activo'))
            ->when($datos['q'] ?? null, fn ($q, $texto) => $q->where(fn ($q) => $q->whereLike('nombre', '%'.$texto.'%')->when(! $publico, fn ($q) => $q->orWhereLike('sku', '%'.$texto.'%')->when(Producto::idDeReferencia($texto), fn ($q, $id) => $q->orWhere('id', $id)))))
            ->when($datos['categoria'] ?? null, fn ($q, $categoria) => $q->where('categoria', $categoria))
            ->when(! $soloActivos ? ($datos['estado'] ?? null) : null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($datos['disponibilidad'] ?? null, fn ($q, $disp) => $q->whereColumn('existencia', $disp === 'disponible' ? '>' : '=', 'reservadas'))
            ->orderBy('nombre')->orderBy('id')->paginate($datos['per_page'] ?? 10)->appends($datos);

        return $request->is('api/*') ? response()->json($productos->through(fn ($p) => $this->datos($p, ! $soloActivos)))
            : view('comercio.productos', compact('productos', 'publico', 'papelera', 'categorias'));
    }

    public function create()
    {
        Gate::authorize('administrar', Venta::class);

        return view('comercio.producto-form', ['producto' => new Producto]);
    }

    public function edit(Producto $producto)
    {
        Gate::authorize('administrar', Venta::class);

        return view('comercio.producto-form', compact('producto'));
    }

    public function store(Request $request)
    {
        return $this->guardar($request, new Producto, 201);
    }

    public function update(Request $request, Producto $producto)
    {
        return $this->guardar($request, $producto, 200);
    }

    private function guardar(Request $request, Producto $producto, int $codigo)
    {
        Gate::authorize('administrar', Venta::class);
        $sku = Rule::unique('productos', 'sku');
        if ($producto->exists) {
            $sku->ignore($producto);
        }
        $datos = $request->validate([
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', $sku],
            'nombre' => 'required|string|max:120', 'categoria' => 'required|string|max:80', 'descripcion' => 'nullable|string|max:2000',
            'precio' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'estado' => 'required|in:activo,inactivo', 'imagen' => ['nullable', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp',
                'max:3072', 'dimensions:max_width=4000,max_height=4000'],
            'imagen_ruta' => 'prohibited', 'existencia' => 'prohibited', 'reservadas' => 'prohibited',
        ], ['required' => 'Completa el campo :attribute.', 'sku.unique' => 'El SKU ya existe, incluso en papelera.',
            'precio.regex' => 'Indica un precio positivo con máximo dos decimales.', 'imagen.mimetypes' => 'Usa una imagen JPEG, PNG o WebP.',
            'imagen.max' => 'La imagen admite hasta 3 MB.', 'prohibited' => 'El campo :attribute no se puede enviar.']);
        $producto = DB::transaction(function () use ($producto, $datos) {
            $actual = $producto->exists ? Producto::lockForUpdate()->findOrFail($producto->id) : $producto;
            if ($datos['estado'] === 'inactivo' && $actual->reservadas > 0) {
                throw new ConflictHttpException('Resuelve los pedidos que tienen unidades apartadas antes de desactivar.');
            }
            if (isset($datos['imagen'])) {
                $imagen = $datos['imagen'];
                $extension = match ($imagen->getMimeType()) {
                    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'
                };
                $ruta = Storage::disk('local')->putFileAs('productos', $imagen, Str::uuid().'.'.$extension);
                if (! $ruta) {
                    throw new ConflictHttpException('No se pudo guardar la imagen.');
                }
                $actual->imagen_ruta = $ruta;
            }
            $actual->forceFill(Arr::except($datos, ['imagen']))->saveOrFail();

            return $actual->refresh();
        }, 3);

        return $request->is('api/*') ? response()->json(['data' => $this->datos($producto, true)], $codigo)
            : redirect()->route('productos.show', $producto)->with('exito', 'Producto guardado.');
    }

    public function show(Request $request, Producto $producto)
    {
        Gate::authorize('operar', Venta::class);
        abort_if(! $request->user()->can('administrar', Venta::class) && $producto->estado !== 'activo', 404);
        $admin = $request->user()->can('administrar', Venta::class);
        $movimientos = $admin && ! $request->is('api/*') ? $producto->movimientos()->latest('id')->paginate(10) : null;

        return $request->is('api/*') ? response()->json(['data' => $this->datos($producto, $admin)])
            : view('comercio.producto-show', compact('producto', 'admin', 'movimientos'));
    }

    public function destroy(Request $request, Producto $producto)
    {
        Gate::authorize('administrar', Venta::class);
        DB::transaction(function () use ($producto) {
            $actual = Producto::lockForUpdate()->findOrFail($producto->id);
            if ($actual->reservadas > 0) {
                throw new ConflictHttpException('Resuelve los apartados antes de archivar el producto.');
            }
            if (! $actual->delete()) {
                throw new ConflictHttpException('No se pudo archivar el producto.');
            }
        }, 3);

        return $request->is('api/*') ? response()->noContent() : redirect()->route('productos.index')->with('exito', 'Producto archivado.');
    }

    public function restaurar(Request $request, int $id)
    {
        Gate::authorize('administrar', Venta::class);
        DB::transaction(function () use ($id) {
            if (! Producto::onlyTrashed()->lockForUpdate()->findOrFail($id)->restore()) {
                throw new ConflictHttpException('No se pudo restaurar el producto.');
            }
        }, 3);

        return $request->is('api/*') ? response()->noContent() : back()->with('exito', 'Producto restaurado.');
    }

    public function imagen(Request $request, int $id)
    {
        $producto = Producto::withTrashed()->findOrFail($id);
        abort_unless(($producto->estado === 'activo' && ! $producto->trashed())
            || $request->user()?->can('administrar', Venta::class), 404);
        $ruta = $producto->imagen_ruta;
        if ($foto = $producto->fotoDemostracion()) {
            return response()->file($foto, [
                'Content-Type' => 'image/jpeg',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=300',
            ]);
        }

        abort_unless($ruta && preg_match('/\Aproductos\/[0-9a-f-]{36}\.(jpg|png|webp)\z/', $ruta) && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300']);
    }

    public function movimientos(Request $request, Producto $producto)
    {
        Gate::authorize('administrar', Venta::class);
        $datos = $request->validate(['tipo' => 'nullable|in:entrada,ajuste,apartado,liberacion,venta,devolucion', 'per_page' => 'nullable|in:10,20,50']);
        $movimientos = $producto->movimientos()->when($datos['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->latest('id')->paginate($datos['per_page'] ?? 10)->appends($datos);

        return response()->json($movimientos);
    }

    public function ajustar(Request $request, Producto $producto, GestionarInventario $inventario)
    {
        Gate::authorize('administrar', Venta::class);
        $datos = $request->validate(['tipo' => 'required|in:entrada,ajuste', 'cantidad' => 'required|integer|between:-1000000,1000000|not_in:0',
            'motivo' => 'nullable|required_if:tipo,ajuste|string|max:255', 'clave_operacion' => 'required|uuid']);
        if ($datos['tipo'] === 'entrada' && $datos['cantidad'] < 1) {
            throw ValidationException::withMessages(['cantidad' => 'La entrada debe ser positiva.']);
        }
        $actual = $inventario->ajustar($producto->id, $datos);

        return $request->is('api/*') ? response()->json(['data' => $this->datos($actual, true)])
            : back()->with('exito', 'Inventario actualizado.');
    }

    private function datos(Producto $p, bool $interno): array
    {
        return $p->only(['id', 'sku', 'nombre', 'categoria', 'descripcion', 'precio', 'estado'])
            + ['disponible' => $p->existencia - $p->reservadas,
                'imagen_url' => ($p->imagen_ruta || $p->fotoDemostracion()) ? route('productos.imagen', $p->id) : null]
            + ($interno ? $p->only(['existencia', 'reservadas', 'deleted_at']) : []);
    }
}
