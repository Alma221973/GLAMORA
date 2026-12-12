<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HorarioEmpleado extends ModelBase
{
    protected $table = 'horarios_empleado';

    protected $fillable = [
        'empleado_id',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }
}
