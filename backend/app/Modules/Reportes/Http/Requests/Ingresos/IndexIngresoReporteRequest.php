<?php

namespace App\Modules\Reportes\Http\Requests\Ingresos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros del reporte 9.1 (RF-001, RF-002, RF-007, RF-010).
 *
 * Las fechas se validan como `Y-m-d`; el resolver las interpreta en la zona
 * horaria configurada.
 */
class IndexIngresoReporteRequest extends FormRequest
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
            'tipo' => ['nullable', 'in:diario,semanal,rango'],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'semana' => ['nullable', 'date_format:Y-m-d'],
            'desde' => ['nullable', 'date_format:Y-m-d', 'required_if:tipo,rango'],
            'hasta' => [
                'nullable',
                'date_format:Y-m-d',
                'required_if:tipo,rango',
                'after_or_equal:desde',
            ],
            'sucursal_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.in' => 'El tipo de reporte debe ser diario, semanal o rango.',
            'fecha.date_format' => 'La fecha debe tener el formato AAAA-MM-DD.',
            'semana.date_format' => 'La fecha de la semana debe tener el formato AAAA-MM-DD.',
            'desde.required_if' => 'El reporte por rango requiere la fecha “desde”.',
            'hasta.required_if' => 'El reporte por rango requiere la fecha “hasta”.',
            'hasta.after_or_equal' => 'La fecha “hasta” no puede ser anterior a “desde”.',
            'sucursal_id.min' => 'La sucursal no es válida.',
        ];
    }
}
