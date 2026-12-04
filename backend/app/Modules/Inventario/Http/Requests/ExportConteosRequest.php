<?php

namespace App\Modules\Inventario\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Exportación del historial de conteos (10.1/RF-010, RF-011).
 */
final class ExportConteosRequest extends FormRequest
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
            'formato' => ['required', 'in:pdf,excel'],
        ];
    }
}
