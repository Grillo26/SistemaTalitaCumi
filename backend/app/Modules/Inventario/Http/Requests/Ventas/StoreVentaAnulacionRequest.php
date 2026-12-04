<?php

namespace App\Modules\Inventario\Http\Requests\Ventas;

use App\Modules\Inventario\Support\VentaPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Confirmación de anulación de una venta (10.3/RF-009, CU-02).
 */
final class StoreVentaAnulacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(VentaPermission::ANNUL);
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
