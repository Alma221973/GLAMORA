<?php

namespace App\Models;

use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends ModelBase
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'nombre',
        'telefono',
        'correo_contacto',
        'fecha_nacimiento',
    ];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date'];
    }

    public function fotoPerfilUrl(): ?string
    {
        if ($this->trashed() || ! auth()->user()?->can('view', $this)) {
            return null;
        }

        $ruta = $this->usuario?->rutaFoto();

        return $ruta && \Illuminate\Support\Facades\Storage::disk('local')->exists($ruta)
            ? route('clientes.foto', $this)
            : null;
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reservaciones(): HasMany
    {
        return $this->hasMany(Reservacion::class, 'cliente_id');
    }
}
