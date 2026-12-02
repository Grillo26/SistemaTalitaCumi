<?php

namespace App\Modules\Pagos\Http\Requests\Anulaciones;

use App\Modules\Pagos\Support\Anulaciones\AnulacionPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.04/RF-001, RF-010, CA-002, CA-008] Validación y autorización del POST
 * de anulación. El motivo debe existir; la Action revalida que esté activo y
 * que “Otro” traiga observaciones.
 */
final class StoreAnulacionPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(AnulacionPermission::ANNUL);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo_id' => ['required', 'integer', 'exists:motivo_anulacion,id'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'efecto_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_id.required' => 'El motivo de anulación es obligatorio.',
            'motivo_id.exists' => 'El motivo de anulación no existe.',
            'observaciones.max' => 'Las observaciones no pueden superar los 1000 caracteres.',
            'efecto_hash.required' => 'Falta la confirmación del efecto. Volvé a cargar la vista previa.',
            'efecto_hash.regex' => 'La huella del efecto no es válida. Volvé a cargar la vista previa.',
        ];
    }
}
