<?php

namespace App\Modules\Pagos\Http\Requests\PlanCuotas;

use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.05/RF-009, CU-03] Filtros del panel de alertas.
 */
final class IndexAlertasCuotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PlanCuotasPermission::VIEW);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sucursal_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'in:todas,por_vencer,vencida'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
