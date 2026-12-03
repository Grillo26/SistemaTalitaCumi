<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaDeleteNotAllowedException extends PagosDomainException
{
    public function __construct(string $message = 'Las cajas no se eliminan: se cierran y, si hace falta, se reabren con autorización.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CAJA_DELETE_NOT_ALLOWED';
    }
}
