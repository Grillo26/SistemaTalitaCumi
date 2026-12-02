<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RF-010] Vista previa del cierre y diferencia calculada por backend.
 */
final class PreviewCierreRequest extends FormRequest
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
            'monto_contado' => ['nullable'],
        ];
    }
}
