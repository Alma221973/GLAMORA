<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\GuardarClienteRequest;
use App\Models\Cliente;
use App\Models\User;
use App\Rules\ClaveNueva;
use App\Enums\UserRole;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attemptWhen($request->validated(), fn (User $usuario) => $usuario->habilitado())) {
            return back()->withErrors([
                'email' => 'El correo o la contraseña son incorrectos.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put('version_acceso.'.$request->user()->id, $request->user()->versionAcceso());

        if (Gate::allows('access-admin')) {
            return redirect()->intended(route('trabajo'));
        }

        return $this->destino($request);
    }

    private function destino(Request $request): RedirectResponse
    {
        $url = $request->session()->pull('url.intended', '');
        if ($request->user()->role === UserRole::Cliente &&
            in_array(explode('?', $url, 2)[0], [route('reservaciones.online'), route('comercio.carrito'), route('comprar'), route('cotizador'), route('perfil'), route('cuenta')], true)) {
            return redirect()->to($url);
        }

        return to_route($request->user()->role === UserRole::Cliente ? 'cuenta' : 'trabajo');
    }

    public function perfil(Request $request): RedirectResponse
    {
        $ficha = new GuardarClienteRequest;
        $datos = $request->validate([
            'nombre' => $ficha->rules()['nombre'],
            'telefono' => ['sometimes', ...$ficha->rules()['telefono']],
            'foto' => 'nullable|file|max:2048|image|mimes:jpeg,png,webp|dimensions:max_width=4096,max_height=4096|prohibited_if:quitar_foto,1',
            'quitar_foto' => 'sometimes|boolean',
        ], $ficha->messages() + [
            'foto.prohibited_if' => 'Elige entre cambiar o quitar la foto.',
            'foto.*' => 'Elige una foto JPG, PNG o WebP de hasta 2 MB y 4096 píxeles por lado.',
        ]);
        $usuario = $request->user();
        DB::transaction(function () use ($datos, $usuario, $request) {
            if (isset($datos['telefono'])) {
                $cliente = Cliente::where('user_id', $usuario->id)->lockForUpdate()->firstOrFail();
                $cliente->update(['telefono' => $datos['telefono']]);
            }
            $usuario->update(['name' => $datos['nombre']]);
            $disco = Storage::disk('local');
            if ($request->hasFile('foto') && ! $disco->putFileAs(dirname($usuario->rutaFoto()), $datos['foto'], 'avatar')) {
                throw ValidationException::withMessages(['foto' => 'No se pudo guardar la foto.']);
            }
            if ($request->boolean('quitar_foto') && ! $disco->delete($usuario->rutaFoto())) {
                throw ValidationException::withMessages(['foto' => 'No se pudo quitar la foto.']);
            }
        });

        return to_route('perfil')->with('exito', 'Tu perfil se actualizó.');
    }

    public function foto(Request $request)
    {
        $disco = Storage::disk('local');
        $ruta = $request->user()->rutaFoto();
        abort_unless($disco->exists($ruta), 404);

        return $disco->response($ruta, 'perfil', [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function registrar(Request $request): RedirectResponse
    {
        $ficha = new GuardarClienteRequest;
        $datos = $request->validate([
            ...array_intersect_key($ficha->rules(), array_flip(['nombre', 'telefono', 'fecha_nacimiento'])),
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', new ClaveNueva, 'confirmed'],
        ], [
            ...$ficha->messages(),
            'email.*' => 'Escribe un correo válido de hasta 254 caracteres.',
            'password.confirmed' => 'Las contraseñas deben coincidir.',
            'password.required' => 'Escribe una contraseña.',
            'password.string' => 'Escribe una contraseña válida.',
        ]);
        $correo = mb_strtolower($datos['email']);
        $error = 'No pudimos crear la cuenta. Intenta iniciar sesión o solicita ayuda en recepción.';

        try {
            $usuario = DB::transaction(function () use ($datos, $correo, $error) {
                if (Cliente::withTrashed()->whereRaw('LOWER(correo_contacto) = ?', [$correo])->exists()
                    || User::whereRaw('LOWER(email) = ?', [$correo])->exists()) {
                    throw ValidationException::withMessages(['email' => $error]);
                }

                $usuario = new User(['name' => $datos['nombre'], 'email' => $correo, 'password' => $datos['password']]);
                $usuario->role = UserRole::Cliente;
                $usuario->saveOrFail();
                Auth::setUser($usuario);
                try {
                    $cliente = new Cliente([
                        'nombre' => $usuario->name,
                        'telefono' => $datos['telefono'],
                        'correo_contacto' => $correo,
                        'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                    ]);
                    $cliente->usuario()->associate($usuario);
                    $cliente->saveOrFail();
                } finally {
                    Auth::guard()->forgetUser();
                }

                return $usuario;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => $error]);
        }

        Auth::login($usuario);
        $request->session()->regenerate();
        $request->session()->put('version_acceso.'.$request->user()->id, $request->user()->versionAcceso());

        return $this->destino($request)->with('exito', 'Tu cuenta está lista. Ya puedes reservar y comprar.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
