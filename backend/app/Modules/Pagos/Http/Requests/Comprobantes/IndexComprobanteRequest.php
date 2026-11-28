<?php

namespace App\Modules\Pagos\Http\Requests\Comprobantes;

use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Enums\TipoComprobante;
use App\Modules\Pagos\Queries\Comprobantes\ListComprobantesQuery;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros del listado de comprobantes (08.02/RF-008).
 */
final class IndexComprobanteRequest extends FormRequest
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
            'periodo_desde' => ['nullable', 'date_format:Y-m-d'],
            'periodo_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:periodo_desde'],
            'paciente_id' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['nullable', 'in:'.implode(',', TipoComprobante::values())],
            'estado' => ['nullable', 'in:'.implode(',', EstadoPago::values())],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'in:'.implode(',', ListComprobantesQuery::SORT)],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}
