<?php

namespace App\Modules\Reportes\Http\Requests\Ingresos;

/**
 * Exportación del reporte 9.1 (RF-008, RF-009).
 *
 * `excel` se materializa como CSV compatible con Excel, siguiendo la
 * convención del proyecto.
 */
final class ExportarIngresoRequest extends IndexIngresoReporteRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'formato' => ['required', 'in:pdf,excel,csv'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'formato.required' => 'Indicá el formato de exportación.',
            'formato.in' => 'El formato debe ser PDF o Excel.',
        ]);
    }
}
