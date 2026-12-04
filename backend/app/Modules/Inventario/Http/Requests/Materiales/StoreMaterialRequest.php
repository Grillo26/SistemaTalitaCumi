<?php

namespace App\Modules\Inventario\Http\Requests\Materiales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta de material con precio y stock inicial (10.2/RF-001).
 */
final class StoreMaterialRequest extends FormRequest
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
            'precio' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:1000000'],
            'activo' => ['sometimes', 'boolean'],
            'stocks' => ['required', 'array', 'min:1'],
            'stocks.*.sucursal_id' => ['required', 'integer', 'exists:sucursal,id', 'distinct'],
            'stocks.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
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
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.gt' => 'El precio debe ser mayor que cero.',
            'precio.max' => 'El precio es demasiado grande.',
            'stock_minimo.required' => 'El stock mínimo es obligatorio.',
            'stock_minimo.min' => 'El stock mínimo no puede ser negativo.',
            'stocks.required' => 'Indicá el stock inicial de al menos una sucursal.',
            'stocks.min' => 'Indicá el stock inicial de al menos una sucursal.',
            'stocks.*.sucursal_id.required' => 'La sucursal es obligatoria.',
            'stocks.*.sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'stocks.*.sucursal_id.distinct' => 'No se puede repetir la misma sucursal.',
            'stocks.*.stock.required' => 'El stock inicial es obligatorio.',
            'stocks.*.stock.min' => 'El stock inicial no puede ser negativo.',
        ];
    }
}
