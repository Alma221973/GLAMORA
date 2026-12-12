<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdministradorDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $connection = (new User)->getConnection();

        if (! app()->isLocal() || $connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'glamora') {
            throw new RuntimeException('Este seeder solo se puede ejecutar en el entorno local con la base MySQL glamora.');
        }

        $console = $this->command ?? throw new RuntimeException('Ejecuta este seeder desde una terminal interactiva.');
        $email = 'admin@glamora.test';

        if (User::query()->where('email', $email)->exists()) {
            $console->warn('El correo ya existe. Se conservaron su rol y su contraseña.');

            return;
        }

        $password = $console->secret('Contraseña para admin@glamora.test', false);

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException('La contraseña no puede estar vacía.');
        }

        if (strlen($password) > 72) {
            throw new RuntimeException('La contraseña supera el límite de 72 bytes de bcrypt.');
        }

        $confirmation = $console->secret('Confirma la contraseña', false);

        if ($password !== $confirmation) {
            throw new RuntimeException('Las contraseñas no coinciden.');
        }

        // El rol lo fija este seeder. El cast de User aplica el hash a la contraseña.
        $user = User::unguarded(fn (): User => User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrador GLAMORA',
                'role' => UserRole::Administrador,
                'password' => $password,
            ],
        ));

        if ($user->wasRecentlyCreated) {
            $console->info('Cuenta de demostración creada.');
        } else {
            $console->warn('El correo ya existe. Se conservaron su rol y su contraseña.');
        }
    }
}
