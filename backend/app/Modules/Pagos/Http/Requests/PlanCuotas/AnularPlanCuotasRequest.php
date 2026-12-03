<?php

namespace App\Modules\Pagos\Http\Requests\PlanCuotas;

use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.05/RN-006, RF-014] Anulación del plan completo.
 */
final class AnularPlanCuotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PlanCuotasPermission::ANNUL);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:500'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
