<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;

class AuthController extends Controller
{
    private const TOKEN_TTL_MINUTES = 120;

    public function login(LoginRequest $request, Timebox $timebox): JsonResponse
    {
        $credentials = $request->validated();

        $user = $timebox->call(function (Timebox $timebox) use ($credentials): ?User {
            $user = User::query()->where('email', $credentials['email'])->first();

            if (! $user || ! Hash::check($credentials['password'], $user->password)) {
                return null;
            }

            $timebox->returnEarly();

            return $user;
        }, 200_000);

        if (! $user) {
            return response()->json(['message' => 'El correo o la contraseña son incorrectos.'], 401);
        }

        $capacidadesModulos = match ($user->role) {
            UserRole::Administrador => [
                'clientes:leer', 'clientes:escribir', 'clientes:administrar',
                'empleados:leer', 'empleados:escribir', 'empleados:administrar',
                'servicios:leer', 'servicios:escribir', 'servicios:administrar',
                'reservaciones:leer', 'reservaciones:escribir', 'reservaciones:administrar',
                'comercio:catalogo', 'comercio:leer', 'comercio:operar', 'comercio:administrar',
                'nominas:administrar',
                'fidelidad:caja', 'fidelidad:administrar',
            ],
            UserRole::RecepcionistaCajero => ['clientes:leer', 'clientes:escribir', 'empleados:leer', 'servicios:leer', 'reservaciones:leer', 'reservaciones:escribir', 'comercio:catalogo', 'comercio:leer', 'comercio:operar', 'fidelidad:caja'],
            UserRole::Empleado => ['servicios:leer', 'reservaciones:leer', 'comercio:catalogo'],
            UserRole::Cliente => ['reservaciones:leer', 'reservaciones:escribir', 'comercio:catalogo', 'comercio:leer', 'comercio:pedir', 'fidelidad:propia'],
        };
        $token = $user->createToken('api-v1', [
            'profile:read', 'token:revoke', ...$capacidadesModulos,
        ], now()->addMinutes(self::TOKEN_TTL_MINUTES));

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_in' => self::TOKEN_TTL_MINUTES * 60,
            'user' => new UserResource($user),
        ])->header('Cache-Control', 'no-store');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => new UserResource($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token revocado correctamente.']);
    }
}
