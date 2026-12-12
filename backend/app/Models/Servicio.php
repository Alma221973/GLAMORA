<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Servicio extends ModelBase
{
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
}
