<?php

namespace App\Modules\Inventario\Http\Requests\Materiales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Actualización de precio con fecha de vigencia (10.2/RF-004, CU-02).
 */
final class UpdatePrecioMaterialRequest extends FormRequest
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
            'precio' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'vigente_desde' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.gt' => 'El precio debe ser mayor que cero.',
            'precio.max' => 'El precio es demasiado grande.',
            'vigente_desde.required' => 'La fecha de vigencia es obligatoria.',
            'vigente_desde.date_format' => 'La fecha de vigencia no tiene un formato válido.',
            'vigente_desde.before_or_equal' => 'La fecha de vigencia no puede ser futura.',
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.',
            'version.required' => 'La versión del registro es obligatoria.',
        ];
    }
}
