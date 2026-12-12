<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $roles = DB::table('roles')->where('es_sistema', true)->where('activo', true)
            ->whereNull('deleted_at')->pluck('id', 'nombre')->all();
        $esperados = ['administrador', 'recepcionista_cajero', 'empleado', 'cliente'];
        if (array_diff($esperados, array_keys($roles))) {
            throw new RuntimeException('Faltan roles de sistema activos.');
        }

        $hayAdmin = false;
        foreach (DB::table('users')->select('role')->cursor() as $usuario) {
            if (! in_array($usuario->role, $esperados, true)) {
                throw new RuntimeException('Hay un rol de usuario sin equivalencia exacta.');
            }
            $hayAdmin = $hayAdmin || $usuario->role === 'administrador';
        }
        if (! $hayAdmin && DB::table('users')->exists()) {
            throw new RuntimeException('Hay usuarios pero falta una cuenta administradora.');
        }

        $cliente = $roles['cliente'];
        if (! Schema::hasColumn('users', 'rol_id')) {
            Schema::table('users', fn (Blueprint $table) => $table->foreignId('rol_id')->default($cliente));
        }
        if (! Schema::hasColumn('users', 'activo')) {
            Schema::table('users', fn (Blueprint $table) => $table->boolean('activo')->default(true));
        }
        if (DB::table('users')->where('activo', false)->exists()) {
            throw new RuntimeException('Hay cuentas inactivas. Revisa la transición.');
        }
        if (! Schema::hasIndex('users', ['rol_id', 'activo'])) {
            Schema::table('users', fn (Blueprint $table) => $table->index(['rol_id', 'activo']));
        }

        DB::transaction(function () use ($roles, $esperados) {
            foreach ($esperados as $nombre) {
                $cuentas = DB::table('users')->where('role', $nombre);
                if ((clone $cuentas)->whereNotIn('rol_id', [$roles['cliente'], $roles[$nombre]])->exists()) {
                    throw new RuntimeException('Existe una asignación incompatible. Revisa las cuentas.');
                }
                $cuentas->where('rol_id', $roles['cliente'])->update(['rol_id' => $roles[$nombre]]);
            }
            $incorrectos = DB::table('users as u')->leftJoin('roles as r', 'r.id', '=', 'u.rol_id')
                ->whereNull('r.id')->orWhereColumn('u.role', '<>', 'r.nombre')->exists();
            if ($incorrectos) {
                throw new RuntimeException('No se pudo verificar la asignación de roles.');
            }
        });

        if (! Schema::hasForeignKey('users', ['rol_id'])) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('rol_id')->references('id')->on('roles')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::table('auditorias_acceso')->exists() || DB::table('permiso_rol')->exists()
            || DB::table('roles')->where('es_sistema', false)->exists()
            || DB::table('users')->where('activo', false)->exists()
            || DB::table('users as u')->join('roles as r', 'r.id', '=', 'u.rol_id')
                ->whereColumn('u.role', '<>', 'r.nombre')->exists()) {
            throw new RuntimeException('La reversión perdería datos de acceso. Operación bloqueada.');
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['rol_id']);
            $table->dropIndex(['rol_id', 'activo']);
            $table->dropColumn(['rol_id', 'activo']);
        });
    }
};
