<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobanteAnulacionDuplicadaException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('Ese pago ya tiene un comprobante de anulación.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'COMPROBANTE_ANULACION_DUPLICADA';
    }
}
