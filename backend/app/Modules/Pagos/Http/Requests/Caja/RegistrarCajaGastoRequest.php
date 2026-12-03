<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RF-005, RN-004, CU-02] Gasto menor con motivo y referencia opcional.
 */
final class RegistrarCajaGastoRequest extends FormRequest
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
            'motivo_codigo' => ['required', 'string', 'max:30', 'exists:caja_gasto_motivo,codigo'],
            'motivo' => ['required', 'string', 'max:200'],
            'monto' => ['required'],
            'comprobante' => ['nullable', 'string', 'max:255'],
            'clave_idempotencia' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9\-_]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_codigo.required' => 'Seleccioná el motivo del gasto.',
            'motivo.required' => 'Describí el motivo del gasto.',
            'clave_idempotencia.required' => 'La clave de registro es obligatoria.',
        ];
    }
}
