<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarClientesRequest extends FormRequest
{
    public const CANTIDADES = [10, 20, 50];

    public function authorize(): bool
    {
        return $this->user()->can($this->routeIs('*.papelera') ? 'viewTrash' : 'viewAny', Cliente::class);
    }

    public function criterios(): array
    {
        return $this->safe()->only(['q', 'fecha', 'fecha_desde', 'fecha_hasta', 'per_page']);
    }

    protected function getRedirectUrl(): string
    {
        return route($this->routeIs('*.papelera') ? 'clientes.papelera' : 'clientes.index');
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'fecha' => ['bail', 'nullable', 'date_format:Y-m-d'],
            'fecha_desde' => ['bail', 'nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => [
                'bail', 'nullable', 'date_format:Y-m-d',
                Rule::when($this->filled('fecha_desde'), ['after_or_equal:fecha_desde']),
            ],
            'per_page' => ['nullable', 'integer', Rule::in(self::CANTIDADES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.string' => 'Escribe un texto para buscar clientes.',
            'q.max' => 'La búsqueda puede tener hasta 100 caracteres.',
            'fecha.date_format' => 'Selecciona una fecha válida.',
            'fecha_desde.date_format' => 'Selecciona una fecha inicial válida.',
            'fecha_hasta.date_format' => 'Selecciona una fecha final válida.',
            'fecha_hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
            'per_page.in' => 'Elige 10, 20 o 50 clientes por página.',
            'per_page.integer' => 'Elige una cantidad válida de clientes por página.',
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La página debe ser mayor o igual a 1.',
        ];
    }
}
