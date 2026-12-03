<?php

namespace App\Modules\Pagos\Http\Requests\PlanCuotas;

use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * [08.05/RF-001, RF-002, RF-003, CA-001, CA-002] Alta de plan de cuotas.
 */
final class StorePlanCuotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PlanCuotasPermission::CREATE);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $max = (int) config('pagos.plan_cuotas_max', 12);

        return [
            'tipo_entidad' => ['required', 'in:inscripcion_sala,paquete_sesiones'],
            'entidad_id' => ['required', 'integer', 'min:1'],
            'cuotas' => ['required', 'array', 'min:1', 'max:'.$max],
            'cuotas.*.monto' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'cuotas.*.fecha_vencimiento' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo_entidad.in' => 'El plan solo aplica a inscripciones a salas o paquetes de sesiones.',
            'cuotas.required' => 'Agregá al menos una cuota.',
            'cuotas.max' => 'La cantidad de cuotas supera el máximo configurado.',
            'cuotas.*.monto.regex' => 'El monto de cada cuota debe ser un decimal con máximo dos decimales.',
            'cuotas.*.fecha_vencimiento.date_format' => 'La fecha de vencimiento debe tener formato AAAA-MM-DD.',
        ];
    }
}
