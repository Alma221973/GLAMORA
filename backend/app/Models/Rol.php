<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Rol extends ModelBase
{
    protected $table = 'roles';
    protected $fillable = ['nombre', 'descripcion', 'activo'];
    protected $attributes = ['es_sistema' => false, 'activo' => true];

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'rol_id');
    }

    public function seleccion(): array
    {
        return DB::table('permiso_rol')->where('rol_id', $this->id)->orderBy('permiso')->pluck('permiso')->all();
    }

    public function permisos(): array
    {
        if ($this->es_sistema) {
            return config('permisos.sistema')[$this->nombre] ?? [];
        }

        $permitidos = array_keys(array_merge(...array_values(config('permisos.grupos'))));
        $permisos = array_values(array_intersect($this->seleccion(), $permitidos));
        for ($i = 0; $i < count($permisos); $i++) {
            foreach (config('permisos.incluye')[$permisos[$i]] ?? [] as $incluido) {
                if (! in_array($incluido, $permisos, true)) {
                    $permisos[] = $incluido;
                }
            }
        }

        return $permisos;
    }
}
