<?php

namespace App\Modules\Reportes\Http\Requests\Alertas;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros del panel 9.2 (RF-010).
 */
class IndexAlertaRequest extends FormRequest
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
            'tipo' => ['nullable', 'in:todas,vencimiento,saldo_pendiente,cuota,entidad'],
            'estado' => ['nullable', 'in:todas,por_vencer,vencida,saldo_pendiente'],
            'incluir_atendidas' => ['nullable', 'boolean'],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_desde'],
            'search' => ['nullable', 'string', 'max:100'],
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
            'tipo.in' => 'El tipo de alerta no es válido.',
            'estado.in' => 'El estado de la alerta no es válido.',
            'fecha_hasta.after_or_equal' => 'La fecha “hasta” no puede ser anterior a “desde”.',
            'sucursal_id.min' => 'La sucursal no es válida.',
        ];
    }
}
