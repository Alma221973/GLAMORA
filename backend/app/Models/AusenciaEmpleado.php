<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AusenciaEmpleado extends ModelBase
{
    protected $table = 'ausencias_empleado';

    protected $fillable = [
        'empleado_id',
        'inicio_at',
        'fin_at',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'inicio_at' => 'immutable_datetime',
            'fin_at' => 'immutable_datetime',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }
}
