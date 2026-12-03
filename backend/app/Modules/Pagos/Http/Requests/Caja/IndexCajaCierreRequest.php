<?php

namespace App\Modules\Pagos\Http\Requests\Caja;

use App\Modules\Pagos\Queries\Caja\ListCajaCierresQuery;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.03/RF-012, FP-04] Filtros del listado de cierres.
 */
final class IndexCajaCierreRequest extends FormRequest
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
            'estado' => ['nullable', 'in:vigente,reemplazado'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'in:'.implode(',', ListCajaCierresQuery::SORT_PERMITIDOS)],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}
