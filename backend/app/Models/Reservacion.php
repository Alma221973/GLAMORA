<?php

namespace App\Models;

use Database\Factories\ReservacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservacion extends ModelBase
{
    /** @use HasFactory<ReservacionFactory> */
    use HasFactory;

    protected $table = 'reservaciones';

    public const ESTADOS = ['pendiente', 'confirmada', 'completada', 'cancelada', 'no_asistio'];

    public const ORIGENES = ['presencial', 'en_linea'];

    public const ZONA_HORARIA = 'America/Tegucigalpa';

    protected $fillable = [
        'cliente_id',
        'inicio_at',
        'fin_at',
        'estado',
        'origen',
        'clave_solicitud',
        'huella_solicitud',
    ];

    protected function casts(): array
    {
        return [
            'inicio_at' => 'immutable_datetime',
            'fin_at' => 'immutable_datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function venta(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Venta::class, 'reservacion_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleReservacion::class, 'reservacion_id');
    }
}
