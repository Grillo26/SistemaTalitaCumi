<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * La entidad no tiene saldo pendiente para planificar (08.05/RF-001).
 */
final class PlanCuotasSinSaldoException extends PagosDomainException
{
    public function __construct(string $message = 'La entidad no tiene saldo pendiente. No se puede crear un plan de cuotas.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'SIN_SALDO_PENDIENTE';
    }
}
