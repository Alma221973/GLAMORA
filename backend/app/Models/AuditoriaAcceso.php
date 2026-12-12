<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditoriaAcceso extends Model
{
    protected $table = 'auditorias_acceso';
    public const UPDATED_AT = null;
    protected $casts = ['valores_anteriores' => 'array', 'valores_nuevos' => 'array'];
}
