<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Empleado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarEmpleadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', Empleado::class);
    }

    protected function prepareForValidation(): void
    {
        $nombre = $this->input('nombre');

        if (is_string($nombre)) {
            $this->merge(['nombre' => trim(preg_replace('/[\p{Z}\s]+/u', ' ', $nombre) ?? $nombre)]);
        }
    }

    public function rules(): array
    {
        $vinculoUnico = Rule::unique('empleados', 'user_id');

        if ($empleado = $this->route('empleado')) {
            $vinculoUnico->ignore($empleado);
        }

        return [
            'nombre' => ['bail', 'required', 'string', 'max:120', 'regex:/\A'.GuardarClienteRequest::PATRON_NOMBRE.'\z/u'],
            'telefono' => ['bail', 'required', 'string', 'max:25', 'regex:/\A'.GuardarClienteRequest::PATRON_TELEFONO.'\z/'],
            'correo_contacto' => ['bail', 'nullable', 'string', 'max:254', 'email'],
            'cargo' => ['required', 'string', 'max:80'],
            'fecha_ingreso' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'estado' => ['required', Rule::in(Empleado::ESTADOS)],
            'user_id' => ['bail', 'nullable', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('id', \App\Models\User::conRol(UserRole::Empleado)->select('id'))), $vinculoUnico],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max.string' => 'El campo :attribute admite hasta :max caracteres.',
            'nombre.regex' => GuardarClienteRequest::ERROR_NOMBRE,
            'telefono.regex' => GuardarClienteRequest::ERROR_TELEFONO,
            'correo_contacto.email' => 'Escribe un correo electrónico válido.',
            'fecha_ingreso.date_format' => 'Selecciona una fecha de ingreso válida.',
            'fecha_ingreso.before_or_equal' => 'La fecha de ingreso no puede estar en el futuro.',
            'estado.in' => 'Selecciona el estado activo o inactivo.',
            'user_id.integer' => 'Selecciona una cuenta válida.',
            'user_id.exists' => 'La cuenta seleccionada debe tener el rol empleado.',
            'user_id.unique' => 'La cuenta ya está vinculada a una ficha de empleado, incluso si está en papelera.',
        ];
    }

    public function attributes(): array
    {
        return ['correo_contacto' => 'correo de contacto', 'fecha_ingreso' => 'fecha de ingreso'];
    }
}
