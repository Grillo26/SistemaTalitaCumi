<?php

namespace App\Modules\Inventario\Http\Requests;

use App\Modules\Inventario\Enums\EstadoArticulo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Exportación del listado de inventario (10.1/RF-010, RF-011).
 */
final class ExportArticulosRequest extends FormRequest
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
            'sort' => ['nullable', 'in:nombre,cantidad,estado,ultimo_conteo,updated_at'],
            'direction' => ['nullable', 'in:asc,desc'],
            'formato' => ['required', 'in:pdf,excel'],
        ];
    }
}
