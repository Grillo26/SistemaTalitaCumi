<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * La cuota ya está anulada (08.05/RF-010).
 */
final class CuotaYaAnuladaException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('La cuota ya está anulada.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CUOTA_YA_ANULADA';
    }
}
