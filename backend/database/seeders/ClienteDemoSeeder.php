<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ClienteDemoSeeder extends Seeder
{
    public function run(): void
    {
        $conexion = (new Cliente)->getConnection();
        $esLocal = app()->isLocal() && $conexion->getDriverName() === 'mysql' && $conexion->getDatabaseName() === 'glamora'
            && $conexion->getConfig('host') === '127.0.0.1' && (int) $conexion->getConfig('port') === 3307;
        $esPrueba = app()->runningUnitTests() && $conexion->getDriverName() === 'sqlite' && $conexion->getDatabaseName() === ':memory:';

        if (! $esLocal && ! $esPrueba) {
            throw new RuntimeException('El seeder requiere MySQL glamora local o SQLite en memoria para pruebas.');
        }

        $guardOriginal = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $usuarioOriginal = $web->user();

        try {
            $conexion->transaction(function () use ($web): void {
                $actor = User::query()->where('email', 'admin@glamora.test')
                    ->where('role', UserRole::Administrador->value)->lockForUpdate()->first();

                if (! $actor) {
                    throw new RuntimeException('Se requiere la cuenta administrativa local admin@glamora.test para auditar el seeder.');
                }

                Auth::shouldUse('web');
                $web->setUser($actor);

                $nombres = ['Ana', 'Beatriz', 'Camila', 'Diana', 'Elena', 'Fernanda', 'Gabriela', 'Inés', 'Julia', 'Laura',
                    'Lucía', 'María', 'Natalia', 'Paola', 'Renata', 'Sara', 'Sofía', 'Teresa', 'Valeria', 'Zoe'];
                $apellidos = ['Flores', 'Núñez', 'Reyes', 'Peña', 'López'];

                foreach ($nombres as $indice => $nombre) {
                    $correo = sprintf('glamora-demo-%02d@example.test', $indice + 1);

                    if (Cliente::withTrashed()->where('correo_contacto', $correo)->exists()) {
                        continue;
                    }

                    Cliente::factory()->create([
                        'nombre' => $nombre.' '.$apellidos[$indice % count($apellidos)],
                        'correo_contacto' => $correo,
                    ]);
                }
            });
        } finally {
            $usuarioOriginal ? $web->setUser($usuarioOriginal) : $web->forgetUser();
            Auth::shouldUse($guardOriginal);
        }
    }
}
