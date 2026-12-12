<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class EmpleadoServicio extends Pivot
{
    protected $table = 'empleado_servicio';
}
