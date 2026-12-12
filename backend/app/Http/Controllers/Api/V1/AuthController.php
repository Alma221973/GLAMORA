<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

            if (! $user || ! $user->habilitado() || ! Hash::check($credentials['password'], $user->password)) {
                return null;
            }

            $timebox->returnEarly();

            return $user;
        }, 200_000);

        if (! $user) {
            return response()->json(['message' => 'El correo o la contraseña son incorrectos.'], 401);
        }

        // Serializar la emisión con los cambios de acceso y la revocación.
        $token = DB::transaction(function () use ($user) {
            $version = $user->versionAcceso();
            $actual = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($actual->habilitado() && $actual->versionAcceso() === $version, 401);

            return $actual->createToken('api-v1', [
                'profile:read', 'token:revoke', ...$actual->permisos(),
            ], now()->addMinutes(self::TOKEN_TTL_MINUTES));
        }, 3);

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

    public function permisos(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $permisos = array_filter($usuario->permisos(), fn ($permiso) => $usuario->tokenCan($permiso));

        return response()->json(['rol' => $usuario->rol->nombre, 'permisos' => array_values($permisos)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token revocado correctamente.']);
    }
}
