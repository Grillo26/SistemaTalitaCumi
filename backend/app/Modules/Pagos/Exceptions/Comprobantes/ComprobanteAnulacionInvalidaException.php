<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobanteAnulacionInvalidaException extends PagosDomainException
{
    public function __construct(string $message = 'El comprobante de anulación requiere un pago anulado con comprobante original.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'COMPROBANTE_ANULACION_INVALIDA';
    }
}
