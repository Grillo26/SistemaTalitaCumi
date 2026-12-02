<?php

namespace App\Modules\Pagos\Http\Requests\Anulaciones;

use App\Modules\Pagos\Queries\Anulaciones\ListAnulacionesQuery;
use App\Modules\Pagos\Support\Anulaciones\AnulacionPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.04/RF-012, RF-013, RF-014, CU-03] Filtros del listado y la exportación.
 * `per_page` máximo 50; el período es de fechas locales y se convierte a UTC
 * en la Query.
 */
final class IndexAnulacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user?->can(AnulacionPermission::VIEW) || $user?->can(AnulacionPermission::EXPORT));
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
            'paciente' => ['nullable', 'string', 'max:255'],
            'motivo_id' => ['nullable', 'integer', 'exists:motivo_anulacion,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'in:'.implode(',', ListAnulacionesQuery::SORT_PERMITIDOS)],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periodo_hasta.after_or_equal' => 'El período “hasta” no puede ser anterior a “desde”.',
            'motivo_id.exists' => 'El motivo de anulación no existe.',
            'per_page.max' => 'El máximo por página es 50.',
        ];
    }
}
