<?php

namespace App\Modules\Pagos\Http\Requests\PlanCuotas;

use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Queries\PlanCuotas\ListPlanesCuotasQuery;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.05/RF-013, RF-015] Filtros del listado y la exportación.
 */
final class IndexPlanCuotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user?->can(PlanCuotasPermission::VIEW) || $user?->can(PlanCuotasPermission::EXPORT));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sucursal_id' => ['nullable', 'integer', 'min:1'],
            'paciente' => ['nullable', 'string', 'max:255'],
            'paciente_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'in:'.implode(',', EstadoPlanCuotas::values())],
            'tipo_entidad' => ['nullable', 'in:inscripcion_sala,paquete_sesiones'],
            'entidad_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'in:'.implode(',', ListPlanesCuotasQuery::SORT_PERMITIDOS)],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}
