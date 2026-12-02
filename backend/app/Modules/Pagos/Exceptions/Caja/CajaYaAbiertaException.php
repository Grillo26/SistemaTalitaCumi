<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaYaAbiertaException extends PagosDomainException
{
    public function __construct(string $message = 'Ya existe una caja abierta para la sucursal y la fecha.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CAJA_YA_ABIERTA';
    }
}
