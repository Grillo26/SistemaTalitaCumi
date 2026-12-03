<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RF-008, RF-010, CU-03] Cierre con efectivo contado.
 */
final class CerrarCajaRequest extends FormRequest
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
            'monto_contado' => ['required'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'confirmar_diferencia' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monto_contado.required' => 'Ingresá el efectivo contado antes de cerrar la caja.',
            'version.required' => 'Actualizá la caja antes de cerrar.',
        ];
    }
}
