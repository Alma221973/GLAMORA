<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Empleado extends ModelBase
{
    use HasFactory;

    public const ESTADOS = ['activo', 'inactivo'];

    protected $table = 'empleados';

    protected $fillable = [
        'nombre',
        'telefono',
        'correo_contacto',
        'cargo',
        'fecha_ingreso',
        'estado',
    ];

    protected function casts(): array
    {
        return ['fecha_ingreso' => 'date'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'empleado_servicio', 'empleado_id', 'servicio_id')
            ->using(EmpleadoServicio::class)->withTimestamps();
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(HorarioEmpleado::class, 'empleado_id');
    }

    public function ausencias(): HasMany
    {
        return $this->hasMany(AusenciaEmpleado::class, 'empleado_id');
    }

    public function detallesReservacion(): HasMany
    {
        return $this->hasMany(DetalleReservacion::class, 'empleado_id');
    }
}
