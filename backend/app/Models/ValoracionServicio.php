<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use LogicException;

class ValoracionServicio extends ModelBase
{
    protected $table = 'valoraciones_servicio';

    protected $attributes = ['estado' => 'pendiente'];

    public const ESTADOS = ['pendiente', 'publicada', 'oculta'];

    protected static function booted(): void
    {
        parent::booted();

        static::creating(function (self $valoracion): void {
            if ($valoracion->estado !== 'pendiente' || ! $valoracion->reservacion()
                ->whereNull('deleted_at')->where('estado', 'completada')
                ->whereHas('detalles', fn ($consulta) => $consulta->where('servicio_id', $valoracion->servicio_id))
                ->exists()) {
                throw ValidationException::withMessages(['servicio_id' => 'El servicio debe pertenecer a una reservación completada.']);
            }
        });

        static::updating(function (self $valoracion): void {
            if (! in_array($valoracion->estado, ['publicada', 'oculta'], true)
                || array_diff(array_keys($valoracion->getDirty()), ['estado', 'motivo_moderacion', 'updated_by', 'updated_at'])) {
                throw new LogicException('La moderación solo puede cambiar el estado y su motivo.');
            }
        });

        static::deleting(static fn () => throw new LogicException('Las valoraciones se moderan y se conservan como historial.'));
    }

    protected function casts(): array
    {
        return ['estrellas' => 'integer'];
    }

    public function reservacion(): BelongsTo
    {
        return $this->belongsTo(Reservacion::class, 'reservacion_id')->withTrashed();
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id')->withTrashed();
    }
}
