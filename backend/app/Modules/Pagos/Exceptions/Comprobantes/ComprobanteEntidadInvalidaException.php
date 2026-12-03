<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobanteEntidadInvalidaException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El pago no tiene una entidad pagable válida para el comprobante.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'COMPROBANTE_ENTIDAD_INVALIDA';
    }
}
