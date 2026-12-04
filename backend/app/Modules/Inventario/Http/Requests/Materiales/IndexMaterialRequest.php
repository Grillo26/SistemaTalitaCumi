<?php

namespace App\Modules\Inventario\Http\Requests\Materiales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Listado y filtros del catálogo de materiales (10.2/RF-008).
 */
final class IndexMaterialRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:150'],
            'sucursal_id' => ['nullable', 'integer', 'exists:sucursal,id'],
            'categoria_id' => ['nullable', 'integer', 'exists:material_categoria,id'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'stock' => ['nullable', 'in:todos,bajo,sin_stock'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'in:nombre,precio,stock_actual,stock_minimo,activo,updated_at'],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}
