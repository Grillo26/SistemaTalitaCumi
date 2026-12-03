<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaGastoNotFoundException extends PagosDomainException
{
    public function __construct(string $message = 'No se encontró el gasto solicitado.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'CAJA_GASTO_NOT_FOUND';
    }
}
