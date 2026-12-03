<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaMontoInvalidoException extends PagosDomainException
{
    public function __construct(string $message = 'El monto debe ser un decimal con máximo dos decimales.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CAJA_MONTO_INVALIDO';
    }
}
