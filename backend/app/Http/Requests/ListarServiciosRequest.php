<?php

namespace App\Http\Requests;

use App\Models\Servicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarServiciosRequest extends FormRequest
{
    public const CANTIDADES = [10, 20, 50];

    public function authorize(): bool
    {
        if ($this->routeIs('servicios.catalogo')) {
            return true;
        }

        return $this->user()->can($this->routeIs('*.papelera') ? 'manage' : 'viewAny', Servicio::class);
    }

    public function criterios(): array
    {
        return $this->safe()->only(['q', 'categoria', 'estado', 'precio_desde', 'precio_hasta', 'per_page']);
    }

    protected function getRedirectUrl(): string
    {
        return route(match (true) {
            $this->routeIs('servicios.catalogo') => 'servicios.catalogo',
            $this->routeIs('*.papelera') => 'servicios.papelera',
            default => 'servicios.index',
        });
    }

    public function rules(): array
    {
        $administrador = ! $this->routeIs('servicios.catalogo') && $this->user()?->can('manage', Servicio::class);

        return [
            'q' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'string', 'max:80'],
            'estado' => $administrador ? ['nullable', Rule::in(Servicio::ESTADOS)] : ['prohibited'],
            'precio_desde' => ['bail', 'nullable', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'precio_hasta' => ['bail', 'nullable', 'numeric', 'decimal:0,2', 'between:0,99999999.99',
                Rule::when(is_numeric($this->input('precio_desde')), ['gte:precio_desde'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::CANTIDADES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'string' => 'Escribe texto para aplicar este filtro.',
            'max.string' => 'Este filtro admite hasta :max caracteres.',
            'estado.in' => 'Selecciona un estado válido.',
            'estado.prohibited' => 'El filtro de estado está reservado para administración.',
            'precio_hasta.gte' => 'El precio máximo debe ser igual o mayor que el mínimo.',
            'numeric' => 'Escribe un precio válido.',
            'decimal' => 'Usa hasta dos decimales.',
            'between.numeric' => 'Escribe un precio entre 0 y 99 999 999,99.',
            'per_page.in' => 'Elige 10, 20 o 50 servicios por página.',
            'per_page.integer' => 'Elige una cantidad válida de servicios por página.',
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La página debe ser mayor o igual a 1.',
        ];
    }
}
