<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servicio extends ModelBase
{
    public function valoracionesPublicadas(): HasMany
    {
        return $this->hasMany(ValoracionServicio::class, 'servicio_id')->where('estado', 'publicada');
    }

    use HasFactory;

    public const ESTADOS = ['activo', 'inactivo'];

    protected $table = 'servicios';

    protected $fillable = [
        'nombre',
        'categoria',
        'descripcion',
        'precio',
        'duracion_minutos',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'duracion_minutos' => 'integer',
        ];
    }

    public function empleados(): BelongsToMany
    {
        return $this->belongsToMany(Empleado::class, 'empleado_servicio', 'servicio_id', 'empleado_id')
            ->using(EmpleadoServicio::class)->withTimestamps();
    }

    public function detallesReservacion(): HasMany
    {
        return $this->hasMany(DetalleReservacion::class, 'servicio_id');
    }
}
