<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CierreDeleteNotAllowedException extends PagosDomainException
{
    public function __construct(string $message = 'Los cierres no se eliminan: se conservan para auditoría (08.03/RN-009).')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CIERRE_DELETE_NOT_ALLOWED';
    }
}
