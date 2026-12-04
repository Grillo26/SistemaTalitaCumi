<?php

namespace App\Modules\Inventario\Http\Requests\Ventas;

use App\Modules\Inventario\Enums\EstadoVentaMaterial;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Exportación del reporte de ventas (10.3/RF-015).
 */
final class ExportVentasRequest extends FormRequest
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
            'paciente_id' => ['nullable', 'integer', 'exists:paciente,id'],
            'material_id' => ['nullable', 'integer', 'exists:material_didactico,id'],
            'estado' => ['nullable', 'in:'.implode(',', EstadoVentaMaterial::values())],
            'periodo_desde' => ['nullable', 'date_format:Y-m-d'],
            'periodo_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:periodo_desde'],
            'sort' => ['nullable', 'in:fecha_venta,total,estado,id'],
            'direction' => ['nullable', 'in:asc,desc'],
            'formato' => ['required', 'in:pdf,excel'],
        ];
    }
}
