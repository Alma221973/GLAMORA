<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Events\NullDispatcher;
use Illuminate\Support\Facades\Auth;
use LogicException;

abstract class ModelBase extends Model
{
    private static function prefijo(): string
    {
        return match (static::class) {
            Cliente::class => 'CLI', Empleado::class => 'EMP', Servicio::class => 'SER',
            Reservacion::class => 'RES', Producto::class => 'PRO', Pedido::class => 'PED',
            Venta::class => 'VTA', default => strtoupper(substr(class_basename(static::class), 0, 3)),
        };
    }

    public function referencia(): string
    {
        return sprintf('%s-%04d', static::prefijo(), $this->getKey());
    }

    public static function idDeReferencia(string $texto): ?int
    {
        if (preg_match('/^'.static::prefijo().'-(\d{1,18})$/iD', trim($texto), $partes)) {
            return (int) $partes[1] ?: null;
        }

        return null;
    }

    use SoftDeletes {
        restore as private restoreSoftDeletedModel;
    }

    private bool $restoringAuditedRecord = false;

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->created_by = self::actorId();
            $model->updated_by = null;
            $model->deleted_by = null;
            $model->{$model->getDeletedAtColumn()} = null;
        });

        static::updating(function (self $model): void {
            $model->created_by = $model->getRawOriginal('created_by');
            $model->updated_by = self::actorId();
            $model->deleted_by = $model->restoringAuditedRecord ? null : $model->getRawOriginal('deleted_by');
            $model->{$model->getDeletedAtColumn()} = $model->restoringAuditedRecord
                ? null
                : $model->getRawOriginal($model->getDeletedAtColumn());
        });
    }

    public function save(array $options = [])
    {
        $this->requireAuditedWrite();

        return parent::save($options);
    }

    public function delete()
    {
        $this->requireAuditedWrite();

        if ($this->getRawOriginal($this->getDeletedAtColumn()) !== null) {
            return false;
        }

        return $this->getConnection()->transaction(fn () => parent::delete());
    }

    public function forceDelete(): never
    {
        throw new LogicException('Los modelos auditados solo permiten borrado suave.');
    }

    public function restore()
    {
        $this->requireAuditedWrite();

        if (! $this->exists || $this->getRawOriginal($this->getDeletedAtColumn()) === null) {
            return false;
        }

        $this->restoringAuditedRecord = true;

        try {
            return $this->getConnection()->transaction(fn () => $this->restoreSoftDeletedModel());
        } finally {
            $this->restoringAuditedRecord = false;
        }
    }

    protected function runSoftDelete(): void
    {
        // Persiste la fecha y el actor juntos, sin guardar otros cambios pendientes.
        $time = $this->freshTimestamp();
        $attributes = [
            $this->getDeletedAtColumn() => $this->fromDateTime($time),
            'deleted_by' => self::actorId(),
        ];

        if ($this->usesTimestamps() && $this->getUpdatedAtColumn() !== null) {
            $attributes[$this->getUpdatedAtColumn()] = $this->fromDateTime($time);
        }

        $this->setKeysForSaveQuery($this->newModelQuery())->update($attributes);
        $this->forceFill($attributes)->syncOriginalAttributes(array_keys($attributes));
        $this->fireModelEvent('trashed', false);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function eliminador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    private function requireAuditedWrite(): void
    {
        $dispatcher = static::getEventDispatcher();

        if ($dispatcher === null || $dispatcher instanceof NullDispatcher) {
            throw new LogicException('No se permiten escrituras silenciosas en modelos auditados.');
        }

        self::actorId();
    }

    private static function actorId(): int
    {
        $id = Auth::id();

        if ($id === null) {
            throw new LogicException('Se requiere un usuario autenticado para auditar la operación.');
        }

        return (int) $id;
    }
}
