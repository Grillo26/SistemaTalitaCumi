<?php

namespace App\Modules\Pagos\Http\Requests\Comprobantes;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Búsqueda por número correlativo (08.02/RF-009).
 */
final class BuscarComprobanteRequest extends FormRequest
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
            'numero' => ['required', 'string', 'min:1', 'max:80'],
        ];
    }
}
