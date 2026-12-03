<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * Los totales del plan no permiten una operación consistente.
 */
final class PlanCuotasSaldoInconsistenteException extends PagosDomainException
{
    public function __construct(string $message = 'El saldo del plan es inconsistente. Recargá la ficha y revisá las cuotas.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_SALDO_INCONSISTENTE';
    }
}
