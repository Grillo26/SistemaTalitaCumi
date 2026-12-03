<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RN-004] Anulación de un gasto con motivo.
 */
final class AnularCajaGastoRequest extends FormRequest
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
            'motivo_anulacion' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_anulacion.required' => 'El motivo de la anulación es obligatorio.',
        ];
    }
}
