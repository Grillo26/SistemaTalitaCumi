<?php

namespace App\Modules\Reportes\Http\Requests\Vencimientos;

/**
 * Exportación PDF/Excel del reporte 9.3 (RF-006, RF-007).
 */
final class ExportarVencimientoRequest extends IndexVencimientoRequest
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
