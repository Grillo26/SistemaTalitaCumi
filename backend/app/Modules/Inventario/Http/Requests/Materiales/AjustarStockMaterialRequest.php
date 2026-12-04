<?php

namespace App\Modules\Inventario\Http\Requests\Materiales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ajuste manual de stock (10.2/RF-005).
 */
final class AjustarStockMaterialRequest extends FormRequest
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
            'sucursal_id' => ['required', 'integer', 'exists:sucursal,id'],
            'stock_nuevo' => ['required', 'integer', 'min:0', 'max:1000000'],
            'motivo' => ['required', 'string', 'min:3', 'max:1000'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sucursal_id.required' => 'La sucursal es obligatoria.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'stock_nuevo.required' => 'El stock nuevo es obligatorio.',
            'stock_nuevo.min' => 'El stock no puede ser negativo.',
            'stock_nuevo.max' => 'El stock es demasiado grande.',
            'motivo.required' => 'El motivo del ajuste es obligatorio.',
            'motivo.min' => 'El motivo debe tener al menos 3 caracteres.',
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.',
            'version.required' => 'La versión del stock es obligatoria.',
        ];
    }
}
