<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;

class GuardarClienteRequest extends FormRequest
{
    public const PATRON_NOMBRE = ' *\p{L}[\p{L}\p{M}]*\.?(?:(?: +|[\'’\-])\p{L}[\p{L}\p{M}]*\.?)* *';

    public const PATRON_TELEFONO = '\+?(?=(?:[ .\(\)\-]*[0-9]){7,15}[ .\(\)\-]*$)(?=.*[0-9\)]$)(?:[0-9]|\([0-9]+\))(?:[0-9 .\-]|\([0-9]+\))*';

    public const ERROR_NOMBRE = 'Escribe un nombre con letras. Puedes usar espacios, apóstrofos, guiones y puntos en iniciales.';

    public const ERROR_TELEFONO = 'Escribe un teléfono de 7 a 15 dígitos. Puedes usar +, espacios, guiones, puntos o paréntesis.';

    protected function prepareForValidation(): void
    {
        $nombre = $this->input('nombre');

        if (is_string($nombre)) {
            $this->merge(['nombre' => trim(preg_replace('/[\p{Z}\s]+/u', ' ', $nombre) ?? $nombre)]);
        }
    }

    public function authorize(): bool
    {
        $cliente = $this->route('cliente');

        return $cliente
            ? $this->user()->can('update', $cliente)
            : $this->user()->can('create', Cliente::class);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['bail', 'required', 'string', 'max:120', 'regex:/\A'.self::PATRON_NOMBRE.'\z/u'],
            'telefono' => ['bail', 'required', 'string', 'max:25', 'regex:/\A'.self::PATRON_TELEFONO.'\z/'],
            'correo_contacto' => ['bail', 'nullable', 'string', 'max:254', 'email'],
            'fecha_nacimiento' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del cliente.',
            'nombre.string' => 'El nombre debe ser texto.',
            'nombre.max' => 'El nombre debe tener como máximo 120 caracteres.',
            'nombre.regex' => self::ERROR_NOMBRE,
            'telefono.required' => 'Escribe el teléfono del cliente.',
            'telefono.string' => 'El teléfono debe ser texto.',
            'telefono.max' => 'El teléfono debe tener como máximo 25 caracteres.',
            'telefono.regex' => self::ERROR_TELEFONO,
            'correo_contacto.string' => 'Escribe un correo electrónico válido.',
            'correo_contacto.email' => 'Escribe un correo electrónico válido.',
            'correo_contacto.max' => 'El correo debe tener como máximo 254 caracteres.',
            'fecha_nacimiento.date_format' => 'Selecciona una fecha de nacimiento válida.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede estar en el futuro.',
        ];
    }
}
