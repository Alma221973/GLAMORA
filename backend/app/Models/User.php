<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = ['activo' => true];

    protected static function booted(): void
    {
        static::creating(function (self $usuario) {
            if (! Schema::hasColumn('users', 'rol_id')) {
                unset($usuario->activo);
                return;
            }
            if (! $usuario->rol_id) {
                $nombre = $usuario->attributes['role'] ?? 'cliente';
                $usuario->asignar(Rol::where('es_sistema', true)->where('activo', true)->where('nombre', $nombre)->sole());
            }
        });
    }

    public function scopeConRol(\Illuminate\Database\Eloquent\Builder $query, UserRole $rol): void
    {
        if (! Schema::hasColumn('users', 'rol_id')) {
            $query->where('role', $rol->value);
            return;
        }

        $query->where('activo', true)->whereHas('rol', fn ($roles) => $roles
            ->where('activo', true)->where('es_sistema', true)->where('nombre', $rol->value));
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    public function asignar(Rol $rol): void
    {
        $this->rol()->associate($rol);
        $this->attributes['role'] = $rol->es_sistema ? $rol->nombre : 'personalizado';
    }

    public function setRoleAttribute(UserRole|string $valor): void
    {
        $this->attributes['role'] = $valor instanceof UserRole ? $valor->value : $valor;
    }

    public function getRoleAttribute(?string $valor): ?UserRole
    {
        if (! $this->rol_id) {
            return ! Schema::hasColumn('users', 'rol_id') ? UserRole::tryFrom($valor ?? '') : null;
        }

        return $this->rol?->es_sistema ? UserRole::tryFrom($this->rol->nombre) : null;
    }

    public function habilitado(): bool
    {
        if (! $this->rol_id) {
            return $this->role !== null;
        }

        return $this->activo && $this->rol?->activo;
    }

    public function permisos(): array
    {
        if (! $this->habilitado()) {
            return [];
        }

        return $this->rol_id ? $this->rol->permisos() : config('permisos.sistema')[$this->role->value];
    }

    public function permite(string $permiso): bool
    {
        return in_array($permiso, $this->permisos(), true);
    }

    public function rutaFoto(): string
    {
        return 'perfiles/'.hash('sha256', $this->id.'|'.$this->getRawOriginal('created_at')).'/avatar';
    }

    public function versionAcceso(): string
    {
        return hash('sha256', $this->id.'|'.$this->rol_id.'|'.$this->getRememberToken().'|'.$this->password);
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'activo' => 'boolean'];
    }
}
