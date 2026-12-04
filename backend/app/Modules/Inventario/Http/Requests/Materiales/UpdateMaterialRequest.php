<?php

namespace App\Modules\Inventario\Http\Requests\Materiales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Edición descriptiva de un material (10.2/RF-006).
 */
final class UpdateMaterialRequest extends FormRequest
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
            'categoria_id' => ['required', 'integer', 'exists:material_categoria,id'],
            'nombre' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:1000000'],
            'version' => ['required', 'integer', 'min:1'],
            'precio' => ['prohibited'],
            'stocks' => ['prohibited'],
            'activo' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'categoria_id.required' => 'La categoría es obligatoria.',
            'categoria_id.exists' => 'La categoría seleccionada no existe.',
            'nombre.required' => 'El nombre del material es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 200 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 2000 caracteres.',
            'stock_minimo.required' => 'El stock mínimo es obligatorio.',
            'stock_minimo.min' => 'El stock mínimo no puede ser negativo.',
            'version.required' => 'La versión del registro es obligatoria.',
            'precio.prohibited' => 'El precio se actualiza desde la acción de precio.',
            'stocks.prohibited' => 'El stock se ajusta desde la acción de stock.',
            'activo.prohibited' => 'El estado se cambia desde la acción de activar o inactivar.',
        ];
    }
}
