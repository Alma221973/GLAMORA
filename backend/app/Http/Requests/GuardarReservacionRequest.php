<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarReservacionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'cita_id' => ['nullable', 'integer', 'min:1'],
            'telefono' => ['nullable', 'string', 'max:25', 'regex:/^\+?[0-9 ()-]+$/', function ($campo, $valor, $error) {
                if (! preg_match('/^[0-9]{7,15}$/', preg_replace('/\D/', '', $valor))) {
                    $error('Ingresa un teléfono con 7 a 15 dígitos.');
                }
            }],
            'inicio' => ['required', 'date_format:Y-m-d\TH:i'],
            'detalles' => ['required', 'array', 'list', 'min:1', 'max:10'],
            'detalles.*' => ['required', 'array:servicio_id,empleado_id'],
            'detalles.*.servicio_id' => ['required', 'integer', 'min:1'],
            'detalles.*.empleado_id' => ['required', 'integer', 'min:1'],
            'clave_solicitud' => [$this->isMethod('post') && ! $this->route('reservacion') ? 'required' : 'nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return ['inicio' => 'fecha y hora', 'detalles' => 'servicios', 'detalles.*.servicio_id' => 'servicio', 'detalles.*.empleado_id' => 'empleado'];
    }

    public function messages(): array
    {
        return [
            'inicio.required' => 'Selecciona un horario disponible.',
            'inicio.date_format' => 'Usa una fecha y hora local con el formato AAAA-MM-DDTHH:mm.',
            'detalles.required' => 'Selecciona al menos un servicio y un profesional.',
            'detalles.list' => 'Los servicios deben enviarse en orden.',
            'detalles.max' => 'La cita puede incluir hasta diez servicios.',
            'detalles.*.servicio_id.required' => 'Selecciona el servicio.',
            'detalles.*.empleado_id.required' => 'Selecciona el profesional.',
            'clave_solicitud.required' => 'Se requiere la clave única de solicitud.',
            'clave_solicitud.uuid' => 'La clave de solicitud debe ser un UUID válido.',
            'telefono.regex' => 'Ingresa un teléfono válido.',
        ];
    }
}
