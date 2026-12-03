<?php

namespace App\Modules\Reportes\Http\Requests\Analitica;

/**
 * Exportación del reporte analítico 9.4.
 */
final class ExportarAnaliticaRequest extends IndexAnaliticaRequest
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
