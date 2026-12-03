<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaFechaInvalidaException extends PagosDomainException
{
    public function __construct(string $message = 'La fecha de caja no es válida.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CAJA_FECHA_INVALIDA';
    }
}
