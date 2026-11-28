<?php

namespace App\Modules\Pagos\Http\Requests\Comprobantes;

use App\Modules\Pagos\Enums\PapelComprobante;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Perfil de papel del PDF (08.02/RF-004).
 */
final class DescargarComprobanteRequest extends FormRequest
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
            'papel' => ['nullable', 'in:'.implode(',', PapelComprobante::values())],
        ];
    }
}
