<?php

namespace App\Modules\Inventario\Http\Requests\Materiales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Activación o inactivación de un material (10.2/RF-007).
 *
 * El motivo es obligatorio solo al inactivar; la Action lo valida.
 */
final class ChangeMaterialStatusRequest extends FormRequest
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
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.',
            'version.required' => 'La versión del registro es obligatoria.',
        ];
    }
}
