<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DetalleReservacion extends ModelBase
{
    protected $table = 'detalles_reservacion';

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (self $detalle): void {
            if ((! $detalle->exists || $detalle->isDirty('empleado_id'))
                && ! $detalle->empleado()->where('estado', 'activo')->exists()) {
                throw ValidationException::withMessages(['empleado_id' => 'Selecciona un empleado activo.']);
            }

            if ((! $detalle->exists || $detalle->isDirty('servicio_id'))
                && ! $detalle->servicio()->where('estado', 'activo')->exists()) {
                throw ValidationException::withMessages(['servicio_id' => 'Selecciona un servicio activo.']);
            }
        });
    }

    protected $fillable = [
        'reservacion_id',
        'servicio_id',
        'empleado_id',
        'orden',
        'inicio_at',
        'fin_at',
        'precio_acordado',
        'duracion_minutos',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'inicio_at' => 'immutable_datetime',
            'fin_at' => 'immutable_datetime',
            'precio_acordado' => 'decimal:2',
            'duracion_minutos' => 'integer',
        ];
    }

    public function reservacion(): BelongsTo
    {
        return $this->belongsTo(Reservacion::class, 'reservacion_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function scopePorValorar(Builder $consulta): Builder
    {
        return $consulta->whereNotExists(fn ($q) => $q->selectRaw('1')->from('valoraciones_servicio')
            ->whereColumn('reservacion_id', 'detalles_reservacion.reservacion_id')
            ->whereColumn('servicio_id', 'detalles_reservacion.servicio_id'));
    }

    public function scopeAgendaVigente(Builder $consulta): Builder
    {
        return $consulta->join('reservaciones', 'reservaciones.id', '=', 'detalles_reservacion.reservacion_id')
            ->select('detalles_reservacion.*')->whereNull('reservaciones.deleted_at')
            ->whereIn('reservaciones.estado', ['pendiente', 'confirmada']);
    }

    public static function exigirAgendaLibre(HasMany $detalles): void
    {
        $esquema = $detalles->getRelated()->getConnection()->getSchemaBuilder();
        if ($esquema->hasTable('detalles_reservacion')
            && $detalles->agendaVigente()->where('detalles_reservacion.fin_at', '>', now())->lockForUpdate()->first()) {
            throw new ConflictHttpException('Reprograma o cancela primero las citas vigentes de esta ficha.');
        }
    }
}
