<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaCierreNotFoundException extends PagosDomainException
{
    public function __construct(string $message = 'No se encontró el cierre de caja solicitado.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'CAJA_CIERRE_NOT_FOUND';
    }
}
