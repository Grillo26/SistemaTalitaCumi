<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaGastoYaAnuladoException extends PagosDomainException
{
    public function __construct(string $message = 'El gasto ya está anulado.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CAJA_GASTO_YA_ANULADO';
    }
}
