<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * La clave de idempotencia se usó con otras imputaciones (08.05/RT-001).
 */
final class CuotaPagoIdempotenciaConflictoException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('La clave de idempotencia ya se usó con otras imputaciones. Recargá el plan antes de reintentar.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CUOTA_PAGO_IDEMPOTENCIA_CONFLICTO';
    }
}
