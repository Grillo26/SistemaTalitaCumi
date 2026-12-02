<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RF-011, RN-008] Reapertura autorizada con motivo.
 */
final class ReabrirCajaRequest extends FormRequest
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
            'sucursal_id' => ['required', 'integer', 'min:1'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'version' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'El motivo de la reapertura es obligatorio.',
        ];
    }
}
