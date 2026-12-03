<?php

namespace App\Modules\Reportes\Http\Requests\Analitica;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Opciones del reporte analítico; no exige período.
 */
final class OpcionesAnaliticaRequest extends FormRequest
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
            'sucursal_id' => ['nullable', 'integer', 'exists:sucursal,id'],
        ];
    }
}
