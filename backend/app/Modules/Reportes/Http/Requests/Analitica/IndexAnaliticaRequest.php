<?php

namespace App\Modules\Reportes\Http\Requests\Analitica;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros del reporte analítico 9.4 (RF-007).
 */
class IndexAnaliticaRequest extends FormRequest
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
            'agrupacion' => ['required', 'in:servicio,profesional,sucursal'],
            'sucursal_id' => ['nullable', 'integer', 'exists:sucursal,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicio,id'],
            'profesional_id' => ['nullable', 'integer', 'exists:profesional,id'],
            'periodo_desde' => ['required', 'date_format:Y-m-d'],
            'periodo_hasta' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:periodo_desde',
            ],
            'comparar' => ['nullable', 'boolean'],
            'comparar_desde' => ['nullable', 'date_format:Y-m-d', 'required_if:comparar,1'],
            'comparar_hasta' => [
                'nullable',
                'date_format:Y-m-d',
                'required_if:comparar,1',
                'after_or_equal:comparar_desde',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'agrupacion.required' => 'Indicá la agrupación del reporte.',
            'agrupacion.in' => 'La agrupación debe ser servicio, profesional o sucursal.',
            'periodo_desde.required' => 'Indicá el inicio del período.',
            'periodo_hasta.required' => 'Indicá el fin del período.',
            'periodo_hasta.after_or_equal' => 'La fecha “hasta” no puede ser anterior a “desde”.',
            'comparar_desde.required_if' => 'Completá el inicio del período anterior.',
            'comparar_hasta.required_if' => 'Completá el fin del período anterior.',
            'comparar_hasta.after_or_equal' => 'El período anterior tiene un rango inválido.',
        ];
    }
}
