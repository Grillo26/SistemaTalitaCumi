<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * La anulación exige motivo (08.05/RN-007, CA-008).
 */
final class PlanCuotasMotivoRequeridoException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El motivo de la anulación es obligatorio.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_MOTIVO_REQUERIDO';
    }
}
