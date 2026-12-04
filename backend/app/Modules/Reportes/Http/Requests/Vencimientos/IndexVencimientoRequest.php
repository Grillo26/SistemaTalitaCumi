<?php

namespace App\Modules\Reportes\Http\Requests\Vencimientos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros del reporte 9.3 (RF-004, RF-010, RF-011).
 */
class IndexVencimientoRequest extends FormRequest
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
            'sucursal_id' => ['nullable', 'integer', 'min:1'],
            'tipo_entidad' => ['nullable', 'in:inscripcion_sala,paquete_sesiones'],
            'estado' => ['nullable', 'in:todos,vencidos,por_vencer'],
            'renovacion' => ['nullable', 'in:todas,renovadas,no_renovadas'],
            'area_id' => ['nullable', 'integer', 'exists:area,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicio,id'],
            'profesional_id' => ['nullable', 'integer', 'exists:profesional,id'],
            'periodo_desde' => ['nullable', 'date_format:Y-m-d', 'required_with:periodo_hasta'],
            'periodo_hasta' => [
                'nullable',
                'date_format:Y-m-d',
                'required_with:periodo_desde',
                'after_or_equal:periodo_desde',
            ],
            'search' => ['nullable', 'string', 'max:100'],
            'incluir_retiradas' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo_entidad.in' => 'El tipo de entidad no es válido.',
            'estado.in' => 'El estado del reporte no es válido.',
            'renovacion.in' => 'El filtro de renovación no es válido.',
            'periodo_hasta.after_or_equal' => 'La fecha “hasta” no puede ser anterior a “desde”.',
            'sucursal_id.min' => 'La sucursal no es válida.',
        ];
    }
}
