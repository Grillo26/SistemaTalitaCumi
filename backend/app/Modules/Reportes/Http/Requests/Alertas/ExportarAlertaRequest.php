<?php

namespace App\Modules\Reportes\Http\Requests\Alertas;

/**
 * Exportación PDF/Excel del panel 9.2 (RF-013).
 */
final class ExportarAlertaRequest extends IndexAlertaRequest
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
