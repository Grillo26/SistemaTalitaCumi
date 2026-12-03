<?php

namespace App\Modules\Reportes\Http\Requests\Alertas;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Configuración de la ventana y la plantilla de WhatsApp (09.2/RF-012).
 */
final class UpdateAlertaConfiguracionRequest extends FormRequest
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
            'dias_alerta_vencimiento' => ['sometimes', 'array'],
            'dias_alerta_vencimiento.valor' => [
                'required_with:dias_alerta_vencimiento',
                'integer',
                'between:1,30',
            ],
            'dias_alerta_vencimiento.version' => [
                'required_with:dias_alerta_vencimiento',
                'integer',
                'min:1',
            ],
            'mensaje_whatsapp' => ['sometimes', 'array'],
            'mensaje_whatsapp.valor' => [
                'required_with:mensaje_whatsapp',
                'string',
                'min:1',
                'max:1000',
            ],
            'mensaje_whatsapp.version' => [
                'required_with:mensaje_whatsapp',
                'integer',
                'min:1',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dias_alerta_vencimiento.valor.between' => 'La anticipación debe estar entre 1 y 30 días.',
            'dias_alerta_vencimiento.version.min' => 'La versión de la anticipación no es válida.',
            'mensaje_whatsapp.valor.max' => 'La plantilla no puede superar los 1000 caracteres.',
            'mensaje_whatsapp.version.min' => 'La versión de la plantilla no es válida.',
        ];
    }
}
