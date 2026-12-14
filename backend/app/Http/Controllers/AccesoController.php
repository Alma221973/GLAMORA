<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaAcceso;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Rol;
use App\Models\User;
use App\Rules\ClaveNueva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccesoController extends Controller
{
    public function usuarios(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:120', 'rol_id' => 'nullable|integer|min:1',
            'activo' => 'nullable|boolean', 'page' => 'nullable|integer|min:1',
        ], ['integer' => 'Selecciona un valor válido.', 'boolean' => 'Selecciona un estado válido.']);
        $usuarios = User::with('rol')->where('role', '!=', 'cliente')->when($filtros['q'] ?? null, fn ($query, $texto) =>
            $query->where(fn ($q) => $q->whereLike('name', "%$texto%")->orWhereLike('email', "%$texto%")))
            ->when($filtros['rol_id'] ?? null, fn ($query, $rol) => $query->where('rol_id', $rol))
            ->when(isset($filtros['activo']), fn ($query) => $query->where('activo', $filtros['activo']))
            ->orderBy('name')->orderBy('id')->paginate(10)->withQueryString();

        return view('acceso.usuarios', ['usuarios' => $usuarios, 'roles' => Rol::where('nombre', '!=', 'cliente')->orderBy('nombre')->get()]);
    }

    public function usuario(?User $usuario = null)
    {
        return view('acceso.usuario', [
            'usuario' => $usuario ?? new User,
            'roles' => Rol::where(fn ($roles) => $roles->where('activo', true)->where('nombre', '!=', 'cliente'))
                ->orWhere('id', $usuario?->rol_id)->orderBy('nombre')->get(),
        ]);
    }

    public function guardarUsuario(Request $request, ?User $usuario = null)
    {
        $datos = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($usuario?->id)],
            'rol_id' => 'required|integer|min:1',
            'activo' => 'required|boolean',
            'password' => ['bail', $usuario ? 'nullable' : 'required', 'string', new ClaveNueva, 'confirmed'],
        ], [
            'required' => 'Completa este campo.', 'email.email' => 'Ingresa un correo válido.',
            'email.unique' => 'Este correo ya está registrado.', 'password.confirmed' => 'Las contraseñas deben coincidir.',
            'max' => 'Usa como máximo :max caracteres.', 'rol_id.*' => 'Selecciona un rol válido.',
            'activo.*' => 'Selecciona un estado válido.', 'string' => 'Escribe un texto válido.',
        ]);
        DB::transaction(function () use ($datos, $usuario, $request) {
            $admin = $this->bloquearAdministracion();
            $rol = Rol::lockForUpdate()->findOrFail($datos['rol_id']);
            $cuenta = $usuario ? User::lockForUpdate()->findOrFail($usuario->id) : new User;
            $antes = $cuenta->exists ? $cuenta->only('rol_id', 'activo') : [];
            if ($rol->es_sistema && $rol->nombre === 'cliente' && $cuenta->rol_id !== $rol->id) {
                throw ValidationException::withMessages(['rol_id' => 'Crea el acceso de la clienta desde su ficha en Clientes.']);
            }
            if (! $rol->activo && $cuenta->rol_id !== $rol->id) {
                throw ValidationException::withMessages(['rol_id' => 'El rol está inactivo.']);
            }
            if ($cuenta->exists && $cuenta->rol_id !== $rol->id &&
                (Cliente::withTrashed()->where('user_id', $cuenta->id)->exists()
                || Empleado::withTrashed()->where('user_id', $cuenta->id)->exists())) {
                throw ValidationException::withMessages(['rol_id' => 'La cuenta tiene una ficha vinculada. Conserva su rol para proteger el historial.']);
            }
            if ($cuenta->rol_id === $admin->id && (! $datos['activo'] || $rol->id !== $admin->id)) {
                if (! $admin->usuarios()->where('activo', true)->whereKeyNot($cuenta->id)->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['rol_id' => 'Debe quedar al menos un administrador activo.']);
                }
                if ($request->user()->is($cuenta)) {
                    throw ValidationException::withMessages(['rol_id' => 'Otro administrador debe modificar tu acceso.']);
                }
            }
            $cuenta->name = $datos['name'];
            $cuenta->email = mb_strtolower($datos['email']);
            if ($cuenta->isDirty('email')) {
                $cuenta->email_verified_at = null;
            }
            $cuenta->activo = $datos['activo'];
            $cuenta->asignar($rol);
            if (isset($datos['password'])) {
                $cuenta->password = $datos['password'];
            }
            $cambios = array_intersect(array_keys($cuenta->getDirty()), ['name', 'email', 'rol_id', 'activo']);
            if ($cuenta->exists && $cuenta->isDirty(['password', 'rol_id', 'activo', 'email'])) {
                $cuenta->tokens()->delete();
                $cuenta->setRememberToken(Str::random(60));
            }
            $cuenta->saveOrFail();
            $this->auditar($usuario ? 'usuario.editado' : 'usuario.creado', $rol, $antes,
                $cuenta->only('rol_id', 'activo') + ['campos' => array_values($cambios), 'cambio_clave' => isset($datos['password'])], $cuenta);
        }, 3);

        return to_route('acceso.usuarios')->with('exito', 'Cuenta guardada.');
    }

    public function roles()
    {
        return view('acceso.roles', ['roles' => Rol::withCount('usuarios')->orderByDesc('es_sistema')->orderBy('nombre')->get()]);
    }

    public function consultarRol(Rol $rol)
    {
        if (! $rol->es_sistema) {
            return to_route('acceso.roles.editar', $rol);
        }

        return view('acceso.rol', ['rol' => $rol->loadCount('usuarios'), 'consulta' => true]);
    }

    public function rol(?Rol $rol = null)
    {
        if ($rol?->es_sistema) {
            return to_route('acceso.roles.show', $rol);
        }

        return view('acceso.rol', ['rol' => $rol?->loadCount('usuarios') ?? new Rol, 'seleccion' => $rol?->seleccion() ?? []]);
    }

    public function guardarRol(Request $request, ?Rol $rol = null)
    {
        abort_if($rol?->es_sistema, 403);
        $catalogo = array_merge(...array_values(config('permisos.grupos')));
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'not_in:personalizado', Rule::unique('roles')->ignore($rol?->id)],
            'descripcion' => 'nullable|string|max:255', 'activo' => 'required|boolean',
            'permisos' => 'sometimes|array|list', 'permisos.*' => ['string', 'distinct', Rule::in(array_keys($catalogo))],
        ], [
            'nombre.not_in' => 'Usa otro nombre para este rol.', 'nombre.required' => 'Escribe el nombre del rol.', 'nombre.unique' => 'Este nombre ya está reservado.',
            'max' => 'Usa como máximo :max caracteres.', 'permisos.*' => 'Selecciona permisos válidos.',
            'activo.*' => 'Selecciona un estado válido.', 'string' => 'Escribe un texto válido.',
        ]);
        DB::transaction(function () use ($rol, $datos) {
            $this->bloquearAdministracion();
            $actual = $rol ? Rol::lockForUpdate()->findOrFail($rol->id) : new Rol;
            abort_if($actual->es_sistema, 403);
            $antes = $rol ? $this->resumen($actual) : [];
            $actual->fill($datos);
            $actual->saveOrFail();
            $permisos = $datos['permisos'] ?? [];
            $pivote = DB::table('permiso_rol')->where('rol_id', $actual->id);
            $pivote->whereNotIn('permiso', $permisos)->delete();
            foreach (array_diff($permisos, $antes['permisos'] ?? []) as $permiso) {
                DB::table('permiso_rol')->insert(['rol_id' => $actual->id, 'permiso' => $permiso]);
            }
            $despues = $this->resumen($actual);
            if ($rol && $antes !== $despues) {
                foreach ($actual->usuarios()->lockForUpdate()->get() as $cuenta) {
                    $cuenta->tokens()->delete();
                    $cuenta->setRememberToken(Str::random(60));
                    $cuenta->saveOrFail();
                }
            }
            $this->auditar($rol ? 'rol.editado' : 'rol.creado', $actual, $antes, $despues);
        }, 3);

        return to_route('acceso.roles')
            ->with('exito', 'Rol guardado.');
    }

    public function eliminar(Rol $rol)
    {
        DB::transaction(function () use ($rol) {
            $this->bloquearAdministracion();
            $actual = Rol::lockForUpdate()->findOrFail($rol->id);
            abort_if($actual->es_sistema, 403);
            if ($actual->usuarios()->exists()) {
                throw ValidationException::withMessages(['rol' => 'Reasigna las cuentas de este rol antes de archivarlo.']);
            }
            $this->auditar('rol.archivado', $actual, $this->resumen($actual), []);
            $actual->delete();
        });

        return to_route('acceso.roles')->with('exito', 'Rol archivado.');
    }

    public function historial()
    {
        $eventos = AuditoriaAcceso::query()
            ->leftJoin('users as actor', 'actor.id', '=', 'auditorias_acceso.administrador_id')
            ->leftJoin('users as cuenta', 'cuenta.id', '=', 'auditorias_acceso.usuario_id')
            ->leftJoin('roles', 'roles.id', '=', 'auditorias_acceso.rol_id')
            ->select('auditorias_acceso.*', 'actor.name as responsable', 'cuenta.name as afectado', 'roles.nombre as rol_actual')
            ->orderByDesc('auditorias_acceso.id')->paginate(15);

        return view('acceso.historial', compact('eventos'));
    }

    private function bloquearAdministracion(): Rol
    {
        $admin = Rol::where('es_sistema', true)->where('nombre', 'administrador')->where('activo', true)->lockForUpdate()->sole();
        abort_unless($admin->usuarios()->whereKey(auth()->id())->where('activo', true)->lockForUpdate()->first(), 403);

        return $admin;
    }

    private function resumen(Rol $rol): array
    {
        return ['nombre' => $rol->nombre, 'activo' => (bool) $rol->activo, 'permisos' => $rol->seleccion()];
    }

    private function auditar(string $accion, Rol $rol, array $antes, array $despues, ?User $usuario = null): void
    {
        (new AuditoriaAcceso)->forceFill([
            'accion' => $accion, 'administrador_id' => auth()->id(), 'rol_id' => $rol->id,
            'usuario_id' => $usuario?->id, 'valores_anteriores' => $antes, 'valores_nuevos' => $despues,
        ])->saveOrFail();
    }
}
