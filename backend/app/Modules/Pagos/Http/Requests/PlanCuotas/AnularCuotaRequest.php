<?php

namespace App\Modules\Pagos\Http\Requests\PlanCuotas;

use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.05/RF-010, RN-007, CA-008] Anulación de una cuota.
 */
final class AnularCuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PlanCuotasPermission::QUOTA_ANNUL);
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
