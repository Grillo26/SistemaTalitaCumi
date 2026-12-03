<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * El plan tiene pagos imputados y no puede modificarse (08.05/RF-012,
 * 08.05/RN-006, 08.05/CA-007).
 */
final class PlanCuotasConPagosException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El plan tiene pagos o imputaciones históricas y no puede modificarse. Anulá el plan y creá uno nuevo.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_CON_PAGOS';
    }
}
