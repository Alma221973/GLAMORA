<?php

namespace App\Http\Requests;

use App\Models\Empleado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarEmpleadosRequest extends FormRequest
{
    public const CANTIDADES = [10, 20, 50];

    public function authorize(): bool
    {
        return $this->user()->can($this->routeIs('*.papelera') ? 'manage' : 'viewAny', Empleado::class);
    }

    public function criterios(): array
    {
        return $this->safe()->only(['q', 'estado', 'fecha', 'fecha_desde', 'fecha_hasta', 'per_page']);
    }

    protected function getRedirectUrl(): string
    {
        return route($this->routeIs('*.papelera') ? 'empleados.papelera' : 'empleados.index');
    }

    public function rules(): array
    {
        $admin = $this->user()->can('manage', Empleado::class);

        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => $admin ? ['nullable', Rule::in(Empleado::ESTADOS)] : ['prohibited'],
            'fecha' => $admin ? ['bail', 'nullable', 'date_format:Y-m-d'] : ['prohibited'],
            'fecha_desde' => $admin ? ['bail', 'nullable', 'date_format:Y-m-d'] : ['prohibited'],
            'fecha_hasta' => $admin ? [
                'bail', 'nullable', 'date_format:Y-m-d',
                Rule::when($this->filled('fecha_desde'), ['after_or_equal:fecha_desde']),
            ] : ['prohibited'],
            'per_page' => ['nullable', 'integer', Rule::in(self::CANTIDADES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.string' => 'Escribe un texto para buscar empleados.',
            'q.max' => 'La búsqueda puede tener hasta 100 caracteres.',
            'prohibited' => 'Este filtro está reservado para administración.',
            'estado.in' => 'Selecciona un estado válido.',
            'fecha.date_format' => 'Selecciona una fecha válida.',
            'fecha_desde.date_format' => 'Selecciona una fecha inicial válida.',
            'fecha_hasta.date_format' => 'Selecciona una fecha final válida.',
            'fecha_hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
            'per_page.in' => 'Elige 10, 20 o 50 empleados por página.',
            'per_page.integer' => 'Elige una cantidad válida de empleados por página.',
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La página debe ser mayor o igual a 1.',
        ];
    }
}
