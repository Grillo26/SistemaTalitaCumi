<?php

namespace App\Modules\Pagos\Actions\PlanCuotas;

use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PlanCuota;

/**
 * Resultado de registrar un pago imputado a un plan.
 */
final readonly class PlanCuotasPagoResultado
{
    public function __construct(
        public PlanCuota $plan,
        public Pago $pago,
        public bool $replay,
    ) {}
}
