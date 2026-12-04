<?php

namespace App\Modules\Inventario\Http\Requests;

use App\Modules\Inventario\Enums\EstadoArticulo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Listado y filtros de artículos (10.1/RF-008).
 */
final class IndexArticuloRequest extends FormRequest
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
            'categoria_id' => ['nullable', 'integer', 'exists:inventario_categoria,id'],
            'estado' => ['nullable', Rule::in(EstadoArticulo::values())],
            'faltantes' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'in:nombre,cantidad,estado,ultimo_conteo,updated_at'],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}
