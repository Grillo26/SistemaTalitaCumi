<?php

namespace App\Modules\Inventario\Http\Requests\Materiales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Listado de categorías de materiales (10.2/RF-002).
 */
final class IndexCategoriaMaterialRequest extends FormRequest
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
            'estado' => ['nullable', 'in:activo,inactivo'],
            'sort' => ['nullable', 'in:nombre,activo,updated_at'],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}
