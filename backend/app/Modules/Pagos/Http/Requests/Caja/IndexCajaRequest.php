<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RF-012] Consulta de la caja de un día.
 */
final class IndexCajaRequest extends FormRequest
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
            'sucursal_id' => ['nullable', 'integer', 'min:1'],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
