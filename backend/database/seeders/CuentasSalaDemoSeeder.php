<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CuentasSalaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $db = DB::connection();
        $local = app()->isLocal() && $db->getDriverName() === 'mysql' && $db->getDatabaseName() === 'glamora'
            && $db->getConfig('host') === '127.0.0.1' && (int) $db->getConfig('port') === 3307;
        $test = app()->runningUnitTests() && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:';
        if ((! $local && ! $test) || ! $this->command) {
            throw new RuntimeException('Usa la consola interactiva local de GLAMORA.');
        }

        $roles = [
            'sala14-cliente0@example.test' => UserRole::Cliente,
            'sala14-equipo0@example.test' => UserRole::Empleado,
            'sala14-caja@example.test' => UserRole::RecepcionistaCajero,
        ];
        $correo = $this->command->choice('Selecciona la cuenta de demostración', array_keys($roles));
        if (User::whereEmail($correo)->exists()) {
            $this->command->warn('Cuenta existente. Se conservan los datos actuales.');

            return;
        }
        $clave = $this->command->secret('Elige una contraseña de al menos 5 caracteres', false);
        validator(['password' => $clave], ['password' => ['required', new \App\Rules\ClaveNueva]],
            ['password.required' => 'Escribe una contraseña.'])->validate();
        if ($clave !== $this->command->secret('Confirma la contraseña', false)) {
            throw new RuntimeException('Las contraseñas deben coincidir.');
        }

        $web = Auth::guard('web');
        $anterior = $web->user();
        try {
            DB::transaction(function () use ($web, $correo, $roles, $clave) {
                $admin = User::whereEmail('admin@glamora.test')->where('role', UserRole::Administrador->value)->lockForUpdate()->sole();
                $web->setUser($admin);
                $rol = $roles[$correo];
                $ficha = match ($rol) {
                    UserRole::Cliente => Cliente::where('nombre', 'Valentina Paz'),
                    UserRole::Empleado => Empleado::where('nombre', 'Alba Ruiz'),
                    default => null,
                };
                $registro = $ficha?->where('correo_contacto', $correo)->whereNull('user_id')
                    ->where('created_by', $admin->id)->lockForUpdate()->sole();
                $usuario = new User(['name' => $registro?->nombre ?? 'Caja de demostración', 'email' => $correo, 'password' => $clave]);
                $usuario->role = $rol;
                $usuario->saveOrFail();
                if ($registro) {
                    $registro->user_id = $usuario->id;
                    $registro->saveOrFail();
                }
            });
        } finally {
            $anterior ? $web->setUser($anterior) : $web->forgetUser();
        }
    }
}
