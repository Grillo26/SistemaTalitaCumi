<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaMotivoInvalidoException extends PagosDomainException
{
    public function __construct(string $message = 'El motivo es obligatorio y no puede superar los 500 caracteres.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CAJA_MOTIVO_INVALIDO';
    }
}
