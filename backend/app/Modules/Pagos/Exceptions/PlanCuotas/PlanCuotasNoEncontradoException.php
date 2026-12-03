<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * Plan de cuotas inexistente o fuera de alcance (08.05/RF-015).
 */
final class PlanCuotasNoEncontradoException extends PagosDomainException
{
    public function __construct(string $message = 'No se encontró el plan de cuotas solicitado.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_NOT_FOUND';
    }
}
