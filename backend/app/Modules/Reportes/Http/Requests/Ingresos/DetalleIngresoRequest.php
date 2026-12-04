<?php

namespace App\Modules\Reportes\Http\Requests\Ingresos;

/**
 * Filtros del detalle paginado del reporte (RF-013).
 */
final class DetalleIngresoRequest extends IndexIngresoReporteRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'concepto' => [
                'nullable',
                'in:inscripcion_sala,paquete_sesiones,atencion_entrevista,atencion_diagnostico,venta_material,otro',
            ],
            'medio_pago' => ['nullable', 'string', 'max:20'],
            'estado' => ['nullable', 'in:vigente,anulado,todos'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'concepto.in' => 'El concepto solicitado no es válido.',
            'estado.in' => 'El estado debe ser vigente, anulado o todos.',
            'per_page.max' => 'El máximo por página es 50.',
        ]);
    }
}
