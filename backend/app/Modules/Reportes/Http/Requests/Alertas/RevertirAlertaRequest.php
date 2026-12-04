<?php

namespace App\Modules\Reportes\Http\Requests\Alertas;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Reversión de una atención (09.2/RF-008).
 */
final class RevertirAlertaRequest extends FormRequest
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
            'motivo_reversion' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_reversion.required' => 'Indicá el motivo de la reversión.',
            'motivo_reversion.min' => 'El motivo debe tener al menos 5 caracteres.',
            'motivo_reversion.max' => 'El motivo no puede superar los 500 caracteres.',
        ];
    }
}
