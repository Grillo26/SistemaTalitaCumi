<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobanteNotFoundException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('No se encontró el comprobante o no tenés acceso a su sucursal.');
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'COMPROBANTE_NOT_FOUND';
    }
}
