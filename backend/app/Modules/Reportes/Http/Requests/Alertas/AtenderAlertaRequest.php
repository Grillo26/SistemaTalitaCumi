<?php

namespace App\Modules\Reportes\Http\Requests\Alertas;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Marcado de una alerta como atendida (09.2/RF-008).
 */
final class AtenderAlertaRequest extends FormRequest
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
            'clave' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
            'tipo_alerta' => ['required', 'in:entidad,cuota'],
            'referencia_tipo' => ['required', 'in:inscripcion_sala,paquete_sesiones,cuota'],
            'referencia_id' => ['required', 'integer', 'min:1'],
            'sucursal_id' => ['required', 'integer', 'min:1'],
            'fecha_referencia' => ['required', 'date_format:Y-m-d'],
            'estado' => ['required', 'in:por_vencer,vencida,saldo_pendiente'],
            'saldo' => ['nullable', 'numeric', 'min:0'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'clave.regex' => 'La clave de la alerta no es válida.',
            'observacion.max' => 'La observación no puede superar los 500 caracteres.',
        ];
    }
}
