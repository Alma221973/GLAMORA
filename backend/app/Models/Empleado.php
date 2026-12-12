<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
}
