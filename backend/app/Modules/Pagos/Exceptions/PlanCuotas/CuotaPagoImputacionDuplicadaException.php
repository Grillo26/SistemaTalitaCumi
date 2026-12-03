<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * La misma cuota aparece dos veces en una imputación (08.05/RF-006).
 */
final class CuotaPagoImputacionDuplicadaException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('La misma cuota no puede imputarse dos veces en el mismo pago.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CUOTA_PAGO_IMPUTACION_DUPLICADA';
    }
}
