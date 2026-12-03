<?php

namespace App\Modules\Pagos\Http\Requests\PlanCuotas;

use App\Modules\Pagos\Support\PagoPermission;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.05/RF-006, CU-02, CA-003, CA-004] Pago imputado a cuotas.
 */
final class RegistrarPagoPlanCuotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user?->can(PagoPermission::REGISTER) && $user?->can(PlanCuotasPermission::VIEW));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'clave_idempotencia' => ['required', 'uuid'],
            'medio_pago' => ['required', 'string', 'max:20'],
            'monto' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'fecha_pago' => ['nullable', 'date_format:Y-m-d'],
            'motivo_fecha_futura' => ['nullable', 'string', 'max:500'],
            'tutor_id' => ['nullable', 'integer', 'min:1'],
            'imputaciones' => ['required', 'array', 'min:1'],
            'imputaciones.*.cuota_id' => ['required', 'integer', 'min:1', 'distinct'],
            'imputaciones.*.monto' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'imputaciones.required' => 'Indicá al menos una cuota a imputar.',
            'imputaciones.*.cuota_id.distinct' => 'La misma cuota no puede repetirse.',
            'monto.regex' => 'El monto debe ser un decimal con máximo dos decimales.',
        ];
    }
}
