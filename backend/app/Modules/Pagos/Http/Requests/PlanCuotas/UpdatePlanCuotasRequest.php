<?php

namespace App\Modules\Pagos\Http\Requests\PlanCuotas;

use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.05/RF-012, CA-007] Edición de un plan sin pagos imputados.
 */
final class UpdatePlanCuotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PlanCuotasPermission::EDIT);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $max = (int) config('pagos.plan_cuotas_max', 12);

        return [
            'version' => ['required', 'integer', 'min:1'],
            'cuotas' => ['required', 'array', 'min:1', 'max:'.$max],
            'cuotas.*.monto' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'cuotas.*.fecha_vencimiento' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
