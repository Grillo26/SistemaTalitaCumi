<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * Cuota inexistente o fuera del plan (08.05/RF-015).
 */
final class CuotaNoEncontradaException extends PagosDomainException
{
    public function __construct(string $message = 'No se encontró la cuota solicitada.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'CUOTA_NOT_FOUND';
    }
}
