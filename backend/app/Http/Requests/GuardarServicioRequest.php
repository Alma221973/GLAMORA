<?php

namespace App\Http\Requests;

use App\Models\Servicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarServicioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', Servicio::class);
    }

    public function rules(): array
    {
        $categoria = $this->input('categoria');
        $nombreUnico = Rule::unique('servicios', 'nombre')->where('categoria', is_string($categoria) ? $categoria : '');
        if ($servicio = $this->route('servicio')) {
            $nombreUnico->ignore($servicio);
        }

        return [
            'nombre' => ['bail', 'required', 'string', 'max:120', $nombreUnico],
            'categoria' => ['required', 'string', 'max:80'],
            'descripcion' => ['required', 'string', 'max:2000'],
            'precio' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'duracion_minutos' => ['bail', 'required', 'integer', 'between:1,720'],
            'estado' => ['required', Rule::in(Servicio::ESTADOS)],
            'imagen' => ['bail', 'nullable', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:3072', 'dimensions:max_width=4000,max_height=4000'],
            'imagen_ruta' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max.string' => 'El campo :attribute admite hasta :max caracteres.',
            'nombre.unique' => 'Ya existe un servicio con ese nombre en esta categoría, incluso en papelera.',
            'precio.numeric' => 'Escribe un precio válido.',
            'precio.decimal' => 'El precio admite hasta dos decimales.',
            'precio.gt' => 'El precio debe ser mayor que cero.',
            'precio.max' => 'El precio supera el importe permitido.',
            'duracion_minutos.integer' => 'La duración debe ser un número entero de minutos.',
            'duracion_minutos.between' => 'La duración debe estar entre 1 y 720 minutos.',
            'estado.in' => 'Selecciona activo o inactivo.',
            'imagen.file' => 'Selecciona un archivo de imagen válido.',
            'imagen.image' => 'Selecciona una imagen válida.',
            'imagen.mimetypes' => 'La imagen debe ser JPEG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede superar 3 MB.',
            'imagen.dimensions' => 'La imagen no puede superar 4000 × 4000 píxeles.',
            'imagen_ruta.prohibited' => 'Sube una imagen mediante el campo imagen.',
        ];
    }

    public function attributes(): array
    {
        return ['descripcion' => 'descripción', 'duracion_minutos' => 'duración', 'categoria' => 'categoría'];
    }
}
