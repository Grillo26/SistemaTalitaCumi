<?php

namespace App\Modules\Pagos\Support\PlanCuotas;

use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;

/**
 * Snapshots de bitácora de 08.05 (08.05/RF-014, 08.05/RNF-012).
 *
 * Solo ids, montos, fechas y estados; no nombres de pacientes.
 */
final class PlanCuotasSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function plan(PlanCuota $plan): array
    {
        return [
            'id' => (int) $plan->id,
            'tipo_entidad' => $plan->tipo_entidad,
            'entidad_id' => (int) $plan->entidad_id,
            'sucursal_id' => (int) $plan->sucursal_id,
            'paciente_id' => (int) $plan->paciente_id,
            'tutor_id' => (int) $plan->tutor_id,
            'monto_total' => (string) $plan->monto_total,
            'monto_pagado' => (string) $plan->monto_pagado,
            'monto_anulado' => (string) $plan->monto_anulado,
            'saldo_pendiente' => (string) $plan->saldo_pendiente,
            'estado' => $plan->estado->value,
            'version' => (int) $plan->version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function cuota(Cuota $cuota): array
    {
        return [
            'id' => (int) $cuota->id,
            'plan_cuotas_id' => (int) $cuota->plan_cuotas_id,
            'numero' => (int) $cuota->numero,
            'monto' => (string) $cuota->monto,
            'monto_pagado' => (string) $cuota->monto_pagado,
            'fecha_vencimiento' => $cuota->fecha_vencimiento->toDateString(),
            'estado' => $cuota->estado->value,
        ];
    }
}
