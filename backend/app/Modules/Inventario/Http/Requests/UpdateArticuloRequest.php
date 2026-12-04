<?php

namespace App\Modules\Inventario\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Edición descriptiva de un artículo (10.1/RF-006).
 *
 * La cantidad, el estado y la sucursal no se editan por esta vía.
 */
final class UpdateArticuloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:200'],
            'categoria_id' => ['required', 'integer', 'exists:inventario_categoria,id'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'unidad' => ['nullable', 'string', 'max:20'],
            'version' => ['required', 'integer', 'min:1'],
            'sucursal_id' => ['prohibited'],
            'cantidad' => ['prohibited'],
            'estado' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del artículo es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 200 caracteres.',
            'categoria_id.required' => 'La categoría es obligatoria.',
            'categoria_id.exists' => 'La categoría seleccionada no existe.',
            'descripcion.max' => 'La descripción no puede superar los 2000 caracteres.',
            'unidad.max' => 'La unidad no puede superar los 20 caracteres.',
            'version.required' => 'La versión del registro es obligatoria.',
            'sucursal_id.prohibited' => 'El artículo no se puede mover de sucursal.',
            'cantidad.prohibited' => 'La cantidad se actualiza registrando un conteo.',
            'estado.prohibited' => 'El estado se actualiza registrando un conteo.',
        ];
    }
}
