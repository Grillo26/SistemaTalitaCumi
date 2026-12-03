<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * El plan no se elimina físicamente (08.05/RNF-005).
 */
final class PlanCuotasDeleteNotAllowedException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('Los planes de cuotas no se eliminan: se anulan con motivo.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_DELETE_NOT_ALLOWED';
    }
}
