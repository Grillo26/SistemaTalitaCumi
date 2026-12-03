<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * La cuota tiene pagos imputados y no se anula individualmente
 * (08.05/RF-010, RN-007).
 */
final class CuotaConPagosException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('La cuota tiene pagos imputados. Anulá el plan y creá uno nuevo para refinanciar.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CUOTA_CON_PAGOS';
    }
}
