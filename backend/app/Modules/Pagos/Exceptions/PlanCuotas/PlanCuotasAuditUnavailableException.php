<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Throwable;

/**
 * La bitácora del plan no está disponible (08.05/RF-014, RNF-012).
 */
final class PlanCuotasAuditUnavailableException extends PagosDomainException
{
    public function __construct(Throwable $previous)
    {
        parent::__construct(
            'No se pudo registrar la operación del plan de cuotas en la bitácora. La operación fue cancelada.',
            0,
            $previous,
        );
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'AUDIT_UNAVAILABLE';
    }
}
