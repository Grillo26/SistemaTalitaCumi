<?php

namespace App\Modules\Inventario\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Paginación del historial de conteos (10.1/RF-005).
 */
final class IndexConteoRequest extends FormRequest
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
