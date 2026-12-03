<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * La cuota no se elimina físicamente (08.05/RNF-005).
 */
final class CuotaDeleteNotAllowedException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('Las cuotas no se eliminan: se anulan con motivo.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CUOTA_DELETE_NOT_ALLOWED';
    }
}
