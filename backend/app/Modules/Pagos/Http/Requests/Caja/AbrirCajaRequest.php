<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RF-001, CU-01] Apertura con monto inicial en efectivo.
 */
final class AbrirCajaRequest extends FormRequest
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
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'monto_inicial' => ['required'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sucursal_id.required' => 'Seleccioná la sucursal de la caja.',
            'monto_inicial.required' => 'Ingresá el monto inicial en efectivo.',
        ];
    }
}
